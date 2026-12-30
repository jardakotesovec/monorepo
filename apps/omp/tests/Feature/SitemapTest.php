<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What search engines are told about the pages of a press. The parts of a large one are tested in OJS. */
final class SitemapTest extends TestCase
{
    use ShelvesBooks;

    public function test_it_has_the_pages_for_guests_and_each_opens(): void
    {
        Storage::fake('local');
        $this->press->update(['about' => ['en' => '<p>Mosses</p>'], 'supported_locales' => ['en', 'fr_CA']]);
        $this->category('wetlands');
        $book = $this->book('Moss', '2026-05-01', $this->series('bogs'))->currentPublication;
        $pdf = $this->fileOf($book, 'application/pdf');
        $epub = $this->fileOf($book, 'application/epub+zip');
        $chapter = Chapter::create(['publication_id' => $book->id, 'title' => ['en' => 'Liverworts'], 'seq' => 1, 'has_page' => true]);
        $none = Chapter::create(['publication_id' => $book->id, 'title' => ['en' => 'Hornworts'], 'seq' => 2]);
        $urls = $this->urls();

        foreach (['', 'about', 'search', 'catalog', 'catalog/newReleases', 'catalog/series/bogs', 'catalog/category/wetlands', "catalog/book/$book->submission_id", "catalog/book/$book->submission_id/chapter/$chapter->id"] as $path) {
            foreach (['en', 'fr_CA'] as $locale) {
                $this->assertContains(rtrim("http://localhost/moss/$locale/$path", '/'), $urls);
            }
        }

        $this->assertContains($pdf, $urls);
        $this->assertNotContains($epub, $urls);
        $this->assertNotContains("http://localhost/moss/en/catalog/book/$book->submission_id/chapter/$none->id", $urls);
        $this->assertNotContains(Publication::query()->findOrFail($this->submission->current_publication_id)->url(), $urls);

        foreach (array_diff($urls, [$pdf]) as $url) {
            $this->guest()->get($url)->assertOk()->assertSee('<link rel="canonical" href="'.e($url).'">', false)->assertDontSee('noindex');
        }
    }

    public function test_a_closed_press_has_none(): void
    {
        $this->guest()->get('/index/sitemap')->assertOk()->assertSee('http://localhost/moss/sitemap');
        $this->guest()->get('/robots.txt')->assertOk()->assertSee('Sitemap: http://localhost/index/sitemap');
        $this->press->update(['restrict_site_access' => true]);
        $this->guest()->get('/index/sitemap')->assertOk()->assertDontSee('moss');
        $this->guest()->get('/moss/sitemap')->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = fn () => count($this->queriesOf(fn () => $this->urls()));
        $this->fileOf($this->putOnline('Moss'), 'application/pdf');
        $count();
        $one = $count();
        $this->fileOf($this->putOnline('Peat'), 'application/pdf');
        $this->fileOf($this->putOnline('Ferns'), 'application/pdf');

        $this->assertSame($one, $count());
    }

    /** @return list<string> */
    private function urls(): array
    {
        $xml = $this->guest()->get('/moss/sitemap')->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8')->getContent();

        return array_map(fn (\SimpleXMLElement $entry) => (string) $entry->loc, iterator_to_array(simplexml_load_string($xml)->children(), false));
    }

    /** @return string its address */
    private function fileOf(Publication $book, string $mimetype): string
    {
        $format = PublicationFormat::create(['publication_id' => $book->id, 'name' => ['en' => $mimetype], 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        $file = SubmissionFile::factory()->for($book->submission)->create(['file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id, 'sales_type' => 'openAccess', 'direct_sales_price' => '0']);
        $file->file->update(['mimetype' => $mimetype]);

        return "http://localhost/moss/catalog/download/$book->submission_id/$format->id/$file->submission_file_id";
    }

    private function putOnline(string $title): Publication
    {
        return $this->book($title, '2026-05-01')->currentPublication;
    }
}
