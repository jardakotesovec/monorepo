<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Files\Terms;
use App\Identifiers\KindsOfPresses;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use App\Publications\BookFacts;
use InvalidArgumentException;
use Pkp\Core\Dois\DepositReceipt;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiDeposit;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiProblem;
use Pkp\Core\Dois\ExportFile;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Publications\WorkMetadata;
use Tests\TestCase;

/** DOIs of books, chapters, publication formats and their files, and what others are told about a book. */
final class DoiTest extends TestCase
{
    private const array TYPES = ['publication', 'chapter', 'representation', 'file'];

    private Chapter $chapter;

    private PublicationFormat $format;

    private SubmissionFile $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->press->update(['enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => self::TYPES, 'doi_creation_time' => 'neverCreationTime']);
        $this->chapter = $this->addChapter('Moss in spring');
        $this->chapter->update(['has_page' => true]);
        $this->format = $this->addFormat('PDF');
        $this->as($this->manager);
        $this->file = SubmissionFile::findOrFail($this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $this->format->id]));
    }

    /** The symbols of version 3: a press goes on with the patterns that it has. */
    public function test_every_kind_has_its_pattern(): void
    {
        $this->press->update([
            'acronym' => ['en' => 'M P!'], 'doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => '%p.%m',
            'doi_chapter_suffix_pattern' => '%p.%m.c%c', 'doi_representation_suffix_pattern' => '%p.%m.%f', 'doi_file_suffix_pattern' => '%p.%m.%f.%s',
        ]);

        $this->assertSame([], $this->assignDois());

        $book = "10.1234/mp.{$this->submission->id}";
        $this->assertSame(
            [$book, "$book.c{$this->chapter->id}", "$book.{$this->format->id}", "$book.{$this->format->id}.{$this->file->id}"],
            $this->names($this->publication(), $this->chapter, $this->format, $this->file),
        );
    }

    public function test_a_symbol_that_has_no_value_is_reported(): void
    {
        $this->press->update(['doi_suffix_type' => 'customPattern', 'doi_chapter_suffix_pattern' => '%x', 'doi_publication_suffix_pattern' => '%c', 'enabled_doi_types' => ['publication', 'chapter']]);
        $this->assertSame(['value_missing', 'value_missing'], $this->assignDois());

        $this->patchJson($this->toPublication("chapters/{$this->chapter->id}"), ['publisherId' => 'spring-1'])->assertOk();
        $this->assertSame(['value_missing'], $this->assignDois());
        $this->assertSame(['10.1234/spring-1'], $this->names($this->chapter));
    }

    public function test_two_chapters_do_not_have_the_same_publisher_id(): void
    {
        $this->patchJson($this->toPublication("chapters/{$this->chapter->id}"), ['publisherId' => 'spring-1'])->assertOk();
        $this->patchJson($this->toPublication("chapters/{$this->chapter->id}"), ['publisherId' => 'spring-1'])->assertOk();
        $this->patchJson($this->toPublication("chapters/{$this->addChapter('Autumn')->id}"), ['publisherId' => 'spring-1'])->assertJsonValidationErrors('publisherId');

        // The new version has the same chapters.
        $version = $this->newVersion();
        $chapter = Chapter::query()->where('publication_id', $version)->where('source_chapter_id', $this->chapter->id)->sole();
        $this->patchJson($this->to("publications/$version/chapters/$chapter->id"), ['publisherId' => 'spring-1'])->assertOk();
    }

    public function test_only_chapters_with_a_page_get_a_doi(): void
    {
        $this->chapter->update(['has_page' => false]);
        $this->assignDois();
        $this->assertNull($this->chapter->refresh()->doi_id);

        // One from before stays in the list.
        $this->chapter->update(['doi_id' => $this->doi('10.1234/old')->id]);
        $this->assertContains('10.1234/old', array_column($this->entries(), 'doi'));
    }

    public function test_versions_share_the_dois_of_what_is_the_same_in_them(): void
    {
        $this->assignDois();
        $version = $this->newVersion();
        $this->addFormat('EPUB');
        $this->assignDois();

        $this->assertSame([$this->entries()[0]['doi']], $this->names(Publication::find($version)));
        $this->assertSame([$this->chapter->refresh()->doi_id], Chapter::query()->where('publication_id', $version)->pluck('doi_id')->all());
        $this->assertCount(2, SubmissionFile::query()->where('doi_id', $this->file->refresh()->doi_id)->get());
        // Book, chapter, two formats and a file.
        $this->assertSame(5, Doi::query()->count());
    }

    public function test_what_got_no_doi_before_takes_that_of_the_other_version(): void
    {
        $version = $this->newVersion();
        $this->assignDois();

        foreach ([Chapter::class, PublicationFormat::class] as $model) {
            $this->assertCount(1, $model::query()->whereIn('publication_id', [$this->chapter->publication_id, $version])->pluck('doi_id')->unique());
        }
        $this->assertCount(1, SubmissionFile::query()->pluck('doi_id')->unique());
        $this->assertSame(4, Doi::query()->count());
    }

    public function test_a_press_can_want_new_dois_for_each_version(): void
    {
        $this->press->update(['doi_versioning' => true]);
        $this->assignDois();
        $version = $this->newVersion();

        $this->assertSame([null], Chapter::query()->where('publication_id', $version)->pluck('doi_id')->all());
        $this->assertSame([null], SubmissionFile::query()->whereKeyNot($this->file->id)->pluck('doi_id')->all());
        $this->assignDois(Publication::find($version));
        $this->assertSame(8, Doi::query()->count());
    }

    public function test_a_press_that_wants_dois_at_once_gets_them_with_what_is_added(): void
    {
        $this->press->update(['doi_creation_time' => 'immediateCreationTime']);
        $file = SubmissionFile::findOrFail($this->addFile('galley', 'Index.pdf', ['publicationFormatId' => $this->format->id]));
        $this->assertNotNull($file->doi_id);
        $this->assertNull(SubmissionFile::findOrFail($this->addFile('productionReady', 'Moss.docx'))->doi_id);

        $chapter = $this->postJson($this->toPublication('chapters'), ['title' => ['en' => 'Autumn'], 'hasPage' => true])->assertCreated()->json('data.id');
        $this->assertNotNull(Chapter::findOrFail($chapter)->doi_id);

        $chapter = $this->addChapter('Winter');
        $this->assertNull($chapter->doi_id);
        $this->patchJson($this->toPublication("chapters/$chapter->id"), ['hasPage' => true])->assertOk();
        $this->assertNotNull($chapter->refresh()->doi_id);
    }

    public function test_dois_are_out_of_date_after_a_change_and_go_with_the_version(): void
    {
        $this->press->update(['doi_versioning' => true, 'doi_creation_time' => 'publicationCreationTime']);
        $version = $this->newVersion();
        $this->assertSame(4, Doi::query()->count());
        Doi::query()->update(['status' => DoiStatus::Registered]);
        $this->assignDois(Publication::find($version));
        $this->assertSame(8, Doi::query()->count());

        $this->patchJson($this->to("publications/{$this->chapter->publication_id}/chapters/{$this->chapter->id}"), ['title' => ['en' => 'Moss in March']])->assertOk();
        $this->assertSame([DoiStatus::Stale], array_unique([$this->chapter->refresh()->doi->status, $this->format->refresh()->doi->status, Doi::findOrFail($this->file->refresh()->doi_id)->status], SORT_REGULAR));

        $this->deleteJson($this->to("publications/$version"))->assertNoContent();
        $this->assertSame(4, Doi::query()->count());
    }

    public function test_the_list_works_without_an_agency(): void
    {
        $this->assignDois();
        $this->getJson($this->url('dois'))->assertOk()->assertJsonPath('data.types', self::TYPES)
            ->assertJsonPath('data.registrationAgency', null)->assertJsonPath('data.registrationAgencies', [])->assertJsonPath('data.can', ['assign' => true, 'deposit' => false]);

        $this->assertSame(self::TYPES, array_column($this->entries(), 'type'));
        $this->assertSame(['Moss in spring', 'Format / PDF', 'PDF / Moss.pdf'], array_slice(array_column($this->entries(), 'label'), 1));
        $this->getJson($this->url('dois/submissions?search=moss'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->url('dois/submissions?search=fern'))->assertOk()->assertJsonCount(0, 'data');

        foreach (array_column($this->entries(), 'doi') as $doi) {
            $this->getJson($this->url("dois/submissions?search=$doi"))->assertOk()->assertJsonCount(1, 'data');
        }
        $this->getJson($this->url('dois/submissions?search=10.1234/nothing'))->assertOk()->assertJsonCount(0, 'data');

        $this->postJson($this->url('dois/deposit'), ['submissionIds' => [$this->submission->id]])->assertJsonPath('data.failed.0.code', 'no_registration_agency');
        $this->postJson($this->url('dois/depositAll'))->assertConflict();
        $this->as($this->editor)->getJson($this->url('dois/submissions'))->assertForbidden();
    }

    public function test_managers_type_in_the_doi_of_a_chapter_and_mark_what_is_registered_elsewhere(): void
    {
        $this->putJson($this->url("dois/chapter/{$this->chapter->id}"), ['doi' => '10.1234/spring'])->assertOk()->assertJsonPath('data.doi', '10.1234/spring');
        $this->putJson($this->url("dois/file/{$this->file->id}"), ['doi' => '10.1234/spring'])->assertConflict();
        $this->putJson($this->url("dois/issue/{$this->file->id}"), ['doi' => '10.1234/issue'])->assertNotFound();
        $this->putJson($this->url("dois/chapter/{$this->addChapter('Without a page')->id}"), ['doi' => '10.1234/hidden'])->assertConflict()->assertJsonPath('code', 'not_public');

        $this->postJson($this->url('dois/markRegistered'), ['submissionIds' => [$this->submission->id]])->assertJsonPath('data.failed.0.code', 'not_published');
        $this->publish();
        $this->postJson($this->url('dois/markRegistered'), ['submissionIds' => [$this->submission->id]])->assertOk()->assertJsonCount(1, 'data.processed');
        $this->assertSame(DoiStatus::Registered, $this->chapter->refresh()->doi->status);
    }

    /** The page of 3.6 is empty then, and a DOI that is typed in for a file is not kept. */
    public function test_a_press_can_give_dois_only_to_files(): void
    {
        $this->press->update(['enabled_doi_types' => ['file']]);
        $list = fn (string $filter) => $this->getJson($this->url("dois/submissions?filter=$filter"))->assertOk();

        $list('needsDoi')->assertJsonPath('data.0.versions.0.dois.*.type', ['file']);
        $this->putJson($this->url("dois/file/{$this->file->id}"), ['doi' => '10.1234/moss'])->assertOk();
        $list('needsDoi')->assertJsonCount(0, 'data');
        $list('hasDoi')->assertJsonPath('data.0.versions.0.dois.0.doi', '10.1234/moss');
    }

    public function test_dois_lead_to_the_book_its_chapters_and_its_formats(): void
    {
        $address = KindsOfPresses::address(...);
        $book = url()->forAnyLanguage(fn () => url("moss/catalog/book/{$this->submission->id}"));

        $this->assertSame(
            [$book, "$book/chapter/{$this->chapter->id}", "$book#format-{$this->format->id}", "$book#format-{$this->format->id}"],
            [$address($this->publication()), $address($this->chapter), $address($this->format), $address($this->file)],
        );

        $version = $this->newVersion();
        $chapter = Chapter::query()->where('publication_id', $version)->sole();
        $this->assertSame("$book/chapter/{$this->chapter->id}", $address($chapter));
        $this->press->update(['doi_versioning' => true]);
        $this->assertSame("$book/version/$version/chapter/{$this->chapter->id}", $address($chapter->fresh()));
    }

    /** No plugin of 3.6 registers DOIs of books, but others can bring one. */
    public function test_an_agency_gets_the_dois_of_the_kinds_that_it_takes(): void
    {
        $agency = new class implements DoiRegistrationAgency
        {
            /** @var list<string> */
            public array $received = [];

            public function name(): string
            {
                return 'books';
            }

            public function title(): string
            {
                return 'Book agency';
            }

            public function problems(Press $press): array
            {
                return [];
            }

            public function types(): array
            {
                return ['publication', KindsOfPresses::CHAPTER];
            }

            public function deposit(DoiDeposit $deposit): DepositReceipt
            {
                $this->received = $deposit->dois->pluck('doi')->all();

                return DepositReceipt::registered();
            }

            public function export(array $deposits): ExportFile
            {
                return ExportFile::ofXml('books', ['books' => '']);
            }

            public function recordUrl(Doi $doi, Press $press): ?string
            {
                return null;
            }
        };
        $this->app->instance($agency::class, $agency);
        app(Extensions::class)->add(DoiRegistrationAgency::class, $agency::class);
        $this->assignDois();
        $this->publish();

        $this->patchJson($this->url('settings/dois'), ['registrationAgency' => 'books', 'enabledDoiTypes' => self::TYPES])->assertJsonValidationErrors('enabledDoiTypes');
        $this->patchJson($this->url('settings/dois'), ['registrationAgency' => 'books', 'automaticDoiDeposit' => true])->assertOk()
            ->assertJsonPath('data.enabledDoiTypes', ['publication', KindsOfPresses::CHAPTER]);
        $this->postJson($this->url('dois/depositAll'))->assertAccepted();

        $this->assertSame($this->names($this->publication(), $this->chapter), $agency->received);
        $this->assertSame(DoiStatus::Registered, $this->chapter->refresh()->doi->status);
        $this->assertSame(DoiStatus::Unregistered, $this->format->refresh()->doi->status);
    }

    /** A type that is only in types() can be chosen in the settings, and then nothing ever gets a DOI. */
    public function test_every_type_is_in_the_list_of_a_book(): void
    {
        $items = app(DoiItems::class);

        $this->assertEqualsCanonicalizing(array_keys($items->types()), array_column($items->of($this->publication()), 'type'));
    }

    public function test_what_no_kind_names_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        IdentifiedKind::of(new Genre, $this->press);
    }

    public function test_what_others_are_told_about_a_book(): void
    {
        $this->publication()->update(['series_position' => '7']);
        Terms::set($this->file, SalesType::NotAvailable);
        $this->format->identificationCodes()->createMany([['code' => '15', 'value' => '978-951-98548-9-2'], ['code' => '03', 'value' => '4006381333931'], ['code' => '02', 'value' => '951-98548-9-x']]);
        $facts = app(BookFacts::class);
        $book = fn () => $this->publication()->load($facts->relations());
        $files = fn () => app(WorkFiles::class)->of($this->publication()->load(app(WorkFiles::class)->relations()));

        $this->assertSame([null, null], [$facts->of($book())->container, $facts->of($book())->volume]);
        $this->assertSame(['9789519854892', '951985489X'], BookFacts::isbns($book()));
        $this->assertSame([[$this->file->id, 'PDF', false]], array_map(fn (WorkFile $file) => [$file->file->id, $file->label, $file->isOpen], $files()));
        $this->assertSame([url("moss/catalog/download/{$this->submission->id}/{$this->format->id}/{$this->file->id}")], array_column($files(), 'address'));

        $series = $this->press->sections()->create(['title' => ['en' => 'Bryology'], 'path' => 'bryology', 'online_issn' => '1234-5679']);
        $this->publication()->update(['series_id' => $series->id]);
        $this->assertSame(['Bryology', '7', ['1234-5679']], [$facts->of($book())->container, $facts->of($book())->volume, $facts->of($book())->issns]);

        $this->format->update(['is_available' => false]);
        $this->assertSame([[], []], [BookFacts::isbns($book()), $files()]);
    }

    public function test_what_formats_of_harvesters_and_citations_tell_about_a_book(): void
    {
        $this->publication()->update(['pages' => '1-99', 'copyright_holder' => ['en' => 'A. Vexley'], 'copyright_year' => 2026]);
        $metadata = new WorkMetadata($this->publication()->load(WorkMetadata::relations()));

        $this->assertSame(['en' => 'On moss'], $metadata->titles());
        $this->assertSame('Moss Press', $metadata->contextName());
        $this->assertSame([[], ['application/pdf']], [$metadata->issns(), $metadata->formats()->all()]);
        $this->assertSame(url("moss/en/catalog/book/{$this->submission->id}"), $metadata->address());
        $this->assertStringContainsString('A. Vexley', (string) $metadata->copyright());
        $this->assertNull($metadata->predecessor());
    }

    /** @return list<string> what could not get one */
    private function assignDois(?Publication $version = null): array
    {
        return array_map(fn (DoiProblem $problem) => $problem->code, app(DoiAssigner::class)->assignTo($version ?? $this->publication(), null));
    }

    /** @return list<string|null> */
    private function names(Model ...$items): array
    {
        return array_map(fn (Model $item) => Doi::find($item->refresh()->getAttribute('doi_id'))?->doi, $items);
    }

    private function doi(string $name): Doi
    {
        return Doi::create(['context_id' => $this->press->id, 'doi' => $name]);
    }

    /** @return list<array<string, mixed>> of the current version in the list */
    private function entries(): array
    {
        return $this->getJson($this->url('dois/submissions'))->assertOk()->json('data.0.versions.0.dois');
    }

    private function newVersion(): int
    {
        $this->publish();

        return $this->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id');
    }

    private function publish(): void
    {
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>']]);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();
    }
}
