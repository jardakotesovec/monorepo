<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Events\ContentViewed;
use App\Files\Terms;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** Files of books in the page, and as a download. */
final class BookFilesTest extends TestCase
{
    use ShelvesBooks;

    private Publication $book;

    private PublicationFormat $format;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([ContentViewed::class]);
        $this->book = $this->book('Moss', '2026-02-01')->currentPublication;
        $this->format = $this->book->publicationFormats()->create(['name' => ['en' => 'Digital'], 'entry_key' => PublicationFormat::DIGITAL, 'seq' => 1, 'is_available' => true, 'is_approved' => true]);
        $this->guest();
    }

    public function test_a_pdf_opens_in_the_page_and_counts_when_it_is_sent(): void
    {
        $file = $this->file('moss.pdf', 'application/pdf', '%PDF-content');
        $download = "http://localhost/moss/en/catalog/download/{$this->book->submission_id}/{$this->format->id}/$file->submission_file_id";

        $this->get("/moss/catalog/view/{$this->book->submission_id}/{$this->format->id}/$file->submission_file_id")->assertOk()
            ->assertSee('viewer.html?file='.urlencode("$download?inline=1"), false)->assertSee('Digital view of the file moss.pdf');
        Event::assertNotDispatched(ContentViewed::class);

        $this->get($download)->assertOk()->assertDownload('moss.pdf');
        $this->get("$download?inline=1")->assertOk()->assertHeader('Content-Disposition', 'inline; filename=moss.pdf');
        Event::assertDispatched(ContentViewed::class, 2);
    }

    public function test_what_no_viewer_shows_is_saved(): void
    {
        $file = $this->file('data.csv', 'text/csv', 'a,b');

        $this->get("/moss/catalog/view/{$this->book->submission_id}/{$this->format->id}/$file->submission_file_id")
            ->assertRedirect("/moss/catalog/download/{$this->book->submission_id}/{$this->format->id}/$file->submission_file_id");
    }

    public function test_an_html_text_shows_with_its_pictures_in_a_sandbox(): void
    {
        $text = $this->file('text.html', 'text/html', '<img src="figure.png"> <a href="omp://monograph/12">{$pressTitle}</a>');
        $picture = $this->file('figure.png', 'image/png', 'PNG', ['file_stage' => FileStage::Dependent, 'assoc_type' => $text->getMorphClass(), 'assoc_id' => $text->submission_file_id]);
        $files = "http://localhost/moss/en/catalog/download/{$this->book->submission_id}/{$this->format->id}";

        $this->get("/moss/catalog/view/{$this->book->submission_id}/{$this->format->id}/$text->submission_file_id")->assertOk()->assertSee("$files/$text->submission_file_id?inline=1", false);
        $page = $this->get("$files/$text->submission_file_id?inline=1")->assertOk()
            ->assertSee("src=\"$files/$picture->submission_file_id\"", false)->assertSee("href=\"http://localhost/moss/en/catalog/book/12\">{$this->press->name}<", false);
        $this->assertStringContainsString('sandbox', $page->headers->get('Content-Security-Policy'));
        $this->get("$files/$picture->submission_file_id")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get("$files/999")->assertNotFound();
        // The text itself saves, so that it never runs as a page of the press.
        $this->get("$files/$text->submission_file_id")->assertOk()->assertDownload('text.html');
        Event::assertDispatched(ContentViewed::class, 2);

        // Before readers can have it, whoever prepares it sees it with its pictures.
        Terms::set($text, SalesType::NotAvailable);
        foreach (["$files/$text->submission_file_id?inline=1", "$files/$picture->submission_file_id"] as $address) {
            $this->guest()->get($address)->assertNotFound();
        }
        $html = $this->as($this->manager)->get("$files/$text->submission_file_id?inline=1")->assertOk()->getContent();
        $this->assertSame(1, preg_match('~src="([^"]+)"~', $html, $found));
        $this->guest()->get(html_entity_decode($found[1]))->assertOk();
        $this->get(html_entity_decode($found[1]).'-')->assertNotFound();
    }

    /** A chapter that is not open does not close the pictures of another one. */
    public function test_media_of_the_book_show_in_every_text_that_is_open(): void
    {
        $closed = $this->file('first.html', 'text/html', '<img src="map.png">');
        $open = $this->file('second.html', 'text/html', '<img src="map.png">');
        $map = $this->file('map.png', 'image/png', 'PNG', ['file_stage' => FileStage::Media, 'assoc_type' => $this->book->getMorphClass(), 'assoc_id' => $this->book->id]);
        Terms::set($closed, SalesType::NotAvailable);
        $address = "/moss/catalog/download/{$this->book->submission_id}/{$this->format->id}/$map->submission_file_id";

        $this->get($address)->assertOk()->assertHeader('Content-Type', 'image/png');
        Terms::set($open, SalesType::NotAvailable);
        $this->get($address)->assertNotFound();
    }

    /** @param array<string, mixed> $attributes */
    private function file(string $name, string $type, string $content, array $attributes = []): SubmissionFile
    {
        Storage::disk('local')->put($path = "presses/{$this->press->id}/$name", $content);
        $file = SubmissionFile::factory()->inStage(FileStage::Galley)->create([
            'submission_id' => $this->book->submission_id, 'file_id' => StoredFile::factory()->create(['path' => $path, 'mimetype' => $type])->file_id,
            'name' => ['en' => $name], 'assoc_type' => $this->format->getMorphClass(), 'assoc_id' => $this->format->id, ...$attributes,
        ]);
        Terms::set($file, SalesType::OpenAccess);

        return $file;
    }
}
