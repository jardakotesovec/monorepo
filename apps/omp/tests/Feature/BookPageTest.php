<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Enums\UsageType;
use App\Enums\WorkType;
use App\Files\Terms;
use App\Models\Chapter;
use App\Models\IdentificationCode;
use App\Models\PublicationDate;
use App\Models\PublicationFormat;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Plugins\PluginManager;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What the page of a book shows beside its text. */
final class BookPageTest extends TestCase
{
    use ShelvesBooks;

    private Publication $book;

    protected function setUp(): void
    {
        parent::setUp();
        $this->book = $this->book('Moss', '2026-02-01')->currentPublication;
        $this->guest();
    }

    /** Each part has its own condition in the view. */
    public function test_it_shows_what_there_is(): void
    {
        $parts = [
            'class="item doi"', 'class="item keywords"', 'class="item abstract"', 'class="item chapters"', 'class="item files"', 'class="item series"',
            'class="item categories"', 'id="data-availability-statement"', 'id="funding-statement"', 'id="funding-data"', 'class="item copyright"', 'class="item license"', 'class="item publication_format"',
        ];
        $shown = fn () => array_values(array_filter($parts, fn (string $part) => str_contains((string) $this->page()->getContent(), $part)));
        $this->book->update(['abstract' => null]);
        $this->assertSame([], $shown());

        $this->press->update(['enable_dois' => true]);
        $this->book->update([
            'series_id' => $this->series('plants')->id, 'keywords' => ['en' => ['Bogs']], 'abstract' => ['en' => '<p>Moss is green.</p>'], 'doi_id' => $this->doi('10.1234/moss'),
            'data_availability' => ['en' => '<p>On request.</p>'], 'funding_statement' => ['en' => '<p>By the bog.</p>'],
            'copyright_holder' => ['en' => 'Ada Lovelace'], 'copyright_year' => 2026, 'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
        ]);
        $this->book->categories()->attach($this->category('green')->id);
        Funder::factory()->for($this->book->submission)->create();
        Chapter::create(['publication_id' => $this->book->id, 'title' => ['en' => 'Liverworts'], 'seq' => 1]);
        $this->file($this->format('PDF', ['doi_id' => $this->doi('10.1234/pdf')]), 'moss.pdf');

        $this->assertSame($parts, $shown());
        $this->page()->assertSee('https://doi.org/10.1234/moss')->assertSee('https://doi.org/10.1234/pdf')->assertSee('alt="CC BY 4.0"', false);
    }

    public function test_an_edited_volume_names_its_editors(): void
    {
        [$author, $editor] = array_map(fn (ContributorRoleType $type) => ContributorRole::factory()->create(['context_id' => $this->press->id, 'contributor_role_identifier' => $type]), [ContributorRoleType::Author, ContributorRoleType::Editor]);
        Contributor::factory()->for($this->book)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']])->roles()->attach($author);
        Contributor::factory()->for($this->book)->create(['given_name' => ['en' => 'Edgar'], 'family_name' => ['en' => 'Deskman']])->roles()->attach($editor);

        $this->page()->assertSeeText('Ada Lovelace')->assertViewHas('editors', fn ($editors) => $editors->isEmpty());
        $this->book->submission->update(['work_type' => WorkType::EditedVolume]);
        $this->page()->assertSeeText('Edgar Deskman')->assertViewHas('editors', fn ($editors) => $editors->map->name()->all() === ['Edgar Deskman']);
    }

    public function test_the_files_of_a_format_the_newest_first(): void
    {
        $pdf = $this->format('PDF');
        $this->file($pdf, 'first.pdf', '2026-01-01');
        $this->format('Paper', ['physical_format' => true, 'entry_key' => 'BB']);
        $this->format('Elsewhere', ['remote_url' => 'https://example.org/moss']);
        $names = fn () => array_map(fn (array $format) => array_column($format['links'], 'label'), $this->page()->viewData('files'));

        // The only file has the name of its format. One without a file is not to be had here.
        $this->assertSame([['PDF'], ['Elsewhere']], $names());
        $this->file($pdf, 'second.pdf', '2026-01-02');
        $this->assertSame([['second.pdf', 'first.pdf'], ['Elsewhere']], $names());
    }

    /** DOIs and URNs of a format lead to its address on this page. */
    public function test_what_the_book_trade_knows_of_a_format(): void
    {
        $format = $this->format('Paperback', ['physical_format' => true, 'entry_key' => 'BC', 'width' => '15', 'width_unit_code' => 'cm', 'height' => '21', 'height_unit_code' => 'cm']);
        IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => '978-3-16-148410-0']);
        // A day, a month, a span, one of the Hijri calendar, and a text.
        foreach ([['11', '00', '20260301'], ['01', '01', '202603'], ['01', '06', '2026030120260401'], ['01', '20', '14470901'], ['01', '12', 'Soon']] as [$role, $form, $date]) {
            PublicationDate::create(['publication_format_id' => $format->id, 'role' => $role, 'date_format' => $form, 'date' => $date]);
        }

        $page = $this->page()->assertSee("id=\"format-$format->id\"", false)->assertSeeText('ISBN-13 (15)');
        $details = $page->viewData('details')[0];
        $this->assertSame(['2026-03-01', '2026-03', '2026-03-01—2026-04-01', '1447-09-01', 'Soon'], array_column($details['dates'], 'value'));
        $this->assertSame([false, false, false, true, false], array_column($details['dates'], 'isHijri'));
        $this->assertSame('15cm x 21cm', $details['dimensions']);
    }

    /** Version 3 did not look at what was typed in, and had other codes. */
    public function test_what_no_date_and_no_code_is_stands_as_it_is(): void
    {
        $format = $this->format('Paperback', ['physical_format' => true, 'entry_key' => 'BC']);
        $dates = [['00', '20231345'], ['00', '2023'], ['00', 'in May'], ['06', '20260301'], ['13', '20260301T0930'], ['99', '2026']];
        foreach ($dates as [$form, $date]) {
            PublicationDate::create(['publication_format_id' => $format->id, 'role' => 'ZZ', 'date_format' => $form, 'date' => $date]);
        }

        $shown = $this->page()->viewData('details')[0]['dates'];
        $this->assertSame(['20231345', '2023', 'in May', '20260301', '2026-03-01', '2026'], array_column($shown, 'value'));
        $this->assertSame('ZZ', $shown[0]['label']);
    }

    public function test_downloads_by_month_if_the_theme_shows_them(): void
    {
        $file = $this->file($this->format('PDF'), 'moss.pdf');
        foreach (['2026-01-31' => 5, '2026-02-03' => 1, '2026-02-04' => 2, '2026-04-01' => 4] as $date => $metric) {
            SubmissionMetric::create(['load_id' => 'a', 'context_id' => $this->press->id, 'submission_id' => $this->book->submission_id, 'submission_file_id' => $file->id, 'assoc_type' => UsageType::File, 'date' => $date, 'metric' => $metric]);
        }

        $this->page()->assertViewHas('downloads', null)->assertDontSee('usageStatsGraph');
        app(PluginManager::class)->settings('default', $this->press)->update(['display_stats' => 'bar']);
        // Those before the book came out were of the press itself.
        $this->page()->assertViewHas('downloads', ['2026-02' => 3, '2026-04' => 4])->assertSee('usageStatsGraph');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        app(PluginManager::class)->settings('default', $this->press)->update(['display_stats' => 'bar']);
        $this->book->update(['series_id' => $this->series('plants')->id]);
        $add = function (string $name) {
            $author = Contributor::factory()->for($this->book)->create();
            $chapter = Chapter::create(['publication_id' => $this->book->id, 'title' => ['en' => $name], 'seq' => 1, 'has_page' => true, 'doi_id' => $this->doi("10.1234/$name")]);
            $chapter->setAuthors([$author->id]);
            $format = $this->format($name, ['doi_id' => $this->doi("10.1234/format-$name")]);
            IdentificationCode::create(['publication_format_id' => $format->id, 'code' => '15', 'value' => '978-3-16-148410-0']);
            PublicationDate::create(['publication_format_id' => $format->id, 'role' => '01', 'date_format' => '00', 'date' => '20260301']);
            $this->file($format, "$name.pdf")->update(['chapter_id' => $chapter->id]);
            $this->file($format, "$name-whole.pdf");
            $this->book->categories()->attach($this->category($name)->id);
        };
        $count = fn () => count($this->queriesOf(fn () => $this->page()));
        $add('one');
        $count();
        $before = $count();
        $add('two');
        $add('three');

        $this->assertSame($before, $count());
    }

    private function page(): TestResponse
    {
        return $this->get("/moss/en/catalog/book/{$this->book->submission_id}")->assertOk();
    }

    private function doi(string $doi): int
    {
        return Doi::factory()->for($this->press)->create(['doi' => $doi])->id;
    }

    /** @param array<string, mixed> $values */
    private function format(string $name, array $values = []): PublicationFormat
    {
        return PublicationFormat::create([
            'publication_id' => $this->book->id, 'name' => ['en' => $name], 'entry_key' => PublicationFormat::DIGITAL, 'physical_format' => false,
            'is_available' => true, 'is_approved' => true, 'seq' => 1 + $this->book->publicationFormats()->count(), ...$values,
        ])->fresh();
    }

    private function file(PublicationFormat $format, string $name, string $created = '2026-01-01'): SubmissionFile
    {
        $file = SubmissionFile::factory()->for($this->book->submission)->create([
            'file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id, 'name' => ['en' => $name], 'created_at' => $created,
        ]);
        Terms::set($file, SalesType::OpenAccess);

        return $file;
    }
}
