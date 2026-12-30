<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Events\ContentViewed;
use App\Files\Terms;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use App\Publications\ContentsOfVersion;
use Illuminate\Support\Facades\Event;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** The page of a chapter, to which its DOI leads. */
final class ChapterPageTest extends TestCase
{
    use ShelvesBooks;

    private Publication $book;

    private Chapter $chapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->press->update(['enable_dois' => true]);
        $this->book = $this->book('Moss', '2026-02-01', $this->series('plants'))->currentPublication;
        $this->book->update(['version_major' => 1, 'version_minor' => 0]);
        $author = Contributor::factory()->for($this->book)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);
        $this->chapter = $this->chapterOf($this->book, 'Liverworts', ['subtitle' => ['en' => 'Without a Root'], 'abstract' => ['en' => '<p>Flat and green.</p>'], 'pages' => '7-19', 'has_page' => true]);
        $this->chapter->setAuthors([$author->id]);
        $this->guest();
    }

    public function test_it_has_its_own_text_and_what_the_book_has(): void
    {
        Event::fake([ContentViewed::class]);
        $file = $this->fileOf($this->chapter, 'liverworts.pdf');
        $this->fileOf(null, 'whole.pdf');

        $this->get($this->address())->assertOk()
            ->assertSeeTextInOrder(['Liverworts: Without a Root', 'Ada Lovelace', 'Flat and green.', 'PDF', 'Moss', '7-19', 'Plants'])
            ->assertSee("href=\"http://localhost/moss/en/catalog/book/{$this->book->submission_id}\"", false)
            // The cover is a link to the book, and has no text of its own.
            ->assertSee('alt="Moss"', false)
            ->assertViewHas('files', fn (array $files) => count($files[0]['links']) === 1 && str_ends_with($files[0]['links'][0]['url'], "/$file"));
        Event::assertDispatched(ContentViewed::class, fn (ContentViewed $event) => $event->chapterId === $this->chapter->id);

        $this->get("/moss/catalog/book/{$this->book->submission_id}")->assertSee("http://localhost/moss/en{$this->address('')}", false);
    }

    public function test_only_a_chapter_that_has_a_page_opens(): void
    {
        $this->get("{$this->address()}9")->assertNotFound();
        $this->chapter->update(['has_page' => false]);
        $this->get($this->address())->assertNotFound();
        $this->get("/moss/catalog/book/{$this->book->submission_id}")->assertDontSee($this->address(''), false);

        // A DOI has to lead somewhere.
        $this->chapter->update(['doi_id' => $this->doi('10.1234/liverworts')]);
        $this->get($this->address())->assertOk()->assertSee('https://doi.org/10.1234/liverworts');

        $this->book->submission->update(['status' => 1]);
        $this->book->update(['status' => 1]);
        $this->get($this->address())->assertNotFound();
        $this->as($this->manager)->get($this->address())->assertOk()->assertSee('noindex')
            // The day on which it will come out is no update.
            ->assertSee('<span>February 1, 2026</span>', false);
    }

    public function test_it_keeps_its_address_through_all_versions(): void
    {
        $this->chapter->update(['doi_id' => $this->doi('10.1234/first')]);
        $hornworts = $this->chapterOf($this->book, 'Hornworts', ['has_page' => true]);
        $second = $this->nextVersion($this->book, ['date_published' => '2026-04-01']);
        $copy = $second->chapters()->get()->first(fn (Chapter $chapter) => (string) $chapter->title === 'Liverworts');
        $copy->update(['title' => ['en' => 'Liverworts Again'], 'doi_id' => null]);
        $second->chapters()->get()->first(fn (Chapter $chapter) => (string) $chapter->title === 'Hornworts')->delete();

        // The number of the first one leads to the present state, as that of the copy does.
        $this->get($this->address())->assertOk()->assertSee('Liverworts Again')->assertDontSee('outdated version')
            // The first one still has the DOI.
            ->assertSee('https://doi.org/10.1234/first');
        $this->get("/moss/catalog/book/{$this->book->submission_id}/chapter/$copy->id")->assertOk()
            ->assertSee('<link rel="canonical" href="http://localhost/moss/en'.$this->address('').'">', false);

        $old = "/moss/catalog/book/{$this->book->submission_id}/version/{$this->book->id}/chapter";
        $this->get("$old/{$this->chapter->id}")->assertOk()->assertSee('outdated version')->assertDontSee('Liverworts Again')
            ->assertSee('<link rel="canonical" href="http://localhost/moss/en'.$this->address('').'">', false);

        // One that was left out later leads to the book.
        $this->get("/moss/catalog/book/{$this->book->submission_id}/chapter/$hornworts->id")->assertNotFound();
        $this->get("$old/$hornworts->id")->assertOk()->assertSee('<link rel="canonical" href="http://localhost/moss/en/catalog/book/'.$this->book->submission_id.'">', false)
            ->assertSeeText('Without this chapter');
    }

    public function test_its_day_counts_only_if_each_chapter_has_one(): void
    {
        $this->chapter->update(['publication_date' => '2025-12-24']);
        $this->get($this->address())->assertOk()->assertDontSee('2025-12-24');

        $this->book->submission->update(['has_chapter_dates' => true]);
        $this->assertTags(['citation_publication_date' => '2025-12-24', 'DC.Date.created' => '2025-12-24']);

        // The next version of the book takes it over.
        $second = $this->nextVersion($this->book, ['date_published' => '2026-04-01']);
        $this->get($this->address())->assertSee('<span>December 24, 2025</span>', false);
        $second->chapters()->sole()->update(['publication_date' => '2026-03-31']);
        $this->get($this->address())->assertSee('<span>December 24, 2025 — Updated on March 31, 2026</span>', false);
    }

    public function test_what_search_engines_learn(): void
    {
        $this->chapter->update(['doi_id' => $this->doi('10.1234/liverworts')]);
        $this->book->update(['keywords' => ['en' => ['Bogs']], 'subjects' => ['en' => ['Botany']]]);
        $file = $this->fileOf($this->chapter, 'liverworts.pdf');
        $whole = $this->fileOf(null, 'whole.pdf');

        $this->assertTags([
            'citation_title' => 'Liverworts: Without a Root', 'citation_inbook_title' => 'Moss', 'citation_author' => 'Ada Lovelace', 'citation_publisher' => 'Moss Press',
            'citation_firstpage' => '7', 'citation_lastpage' => '19', 'citation_doi' => '10.1234/liverworts', 'citation_publication_date' => '2026-02-01',
            'citation_abstract_html_url' => "http://localhost{$this->address()}",
            'citation_pdf_url' => "http://localhost/moss/catalog/download/{$this->book->submission_id}/{$this->book->publicationFormats()->value('publication_format_id')}/$file",
            'DC.Type' => 'Text.Chapter', 'DC.Title' => 'Liverworts: Without a Root', 'DC.Identifier.DOI' => '10.1234/liverworts',
            // Of the book
            'citation_keywords' => 'Bogs', 'DC.Subject' => 'Botany',
        ]);
        $this->get($this->address())->assertDontSee("/$whole\"", false);
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = fn () => count($this->queriesOf(fn () => $this->get($this->address())->assertOk()));
        $add = function (string $title) {
            $chapter = $this->chapterOf($this->book, $title, ['has_page' => true]);
            $chapter->setAuthors([Contributor::factory()->for($this->book)->create()->id]);
            $this->fileOf($this->chapter, "$title.pdf");
        };
        $add('Hornworts');
        $count();
        $one = $count();
        $add('Quillworts');
        $add('Lichens');

        $this->assertSame($one, $count());
    }

    /** @param array<string, string> $tags */
    private function assertTags(array $tags): void
    {
        $page = (string) $this->get($this->address())->assertOk()->getContent();

        foreach ($tags as $name => $content) {
            $this->assertMatchesRegularExpression("~<meta name=\"$name\"[^>]* content=\"".preg_quote($content).'"~', $page);
        }
    }

    /** @param string $context where the address begins, empty for its end only */
    private function address(string $context = '/moss'): string
    {
        return "$context/catalog/book/{$this->book->submission_id}/chapter/{$this->chapter->id}";
    }

    /** @param array<string, mixed> $values */
    private function chapterOf(Publication $book, string $title, array $values = []): Chapter
    {
        return Chapter::create(['publication_id' => $book->id, 'title' => ['en' => $title], 'seq' => 1 + $book->chapters()->count(), ...$values])->fresh();
    }

    private function doi(string $doi): int
    {
        return Doi::factory()->for($this->press)->create(['doi' => $doi])->id;
    }

    private function fileOf(?Chapter $chapter, string $name): int
    {
        $format = $this->book->publicationFormats()->first() ?? PublicationFormat::create(['publication_id' => $this->book->id, 'name' => ['en' => 'PDF'], 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        $file = SubmissionFile::factory()->for($this->book->submission)->create([
            'file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id, 'name' => ['en' => $name], 'chapter_id' => $chapter?->id,
        ]);
        $file->file->update(['mimetype' => 'application/pdf']);
        Terms::set($file, SalesType::OpenAccess);

        return $file->id;
    }

    /** @param array<string, mixed> $values */
    private function nextVersion(Publication $book, array $values): Publication
    {
        $next = app(CreateVersion::class)->handle($book, null, false, $this->manager, app(ContentsOfVersion::class)->copy(...));
        app(PublishPublication::class)->handle($next, $this->manager);
        $next->refresh()->update($values);

        return $next;
    }
}
