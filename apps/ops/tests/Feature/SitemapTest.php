<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** What search engines are told about the pages of a server. The parts of a large one are tested in OJS. */
final class SitemapTest extends TestCase
{
    public function test_it_has_the_pages_for_guests_and_each_opens(): void
    {
        Storage::fake('local');
        $this->server->update(['about' => ['en' => '<p>Mosses</p>'], 'supported_locales' => ['en', 'fr_CA']]);
        $preprint = $this->putOnline('Moss');
        $pdf = $this->fileOf($preprint, 'application/pdf');
        $epub = $this->fileOf($preprint, 'application/epub+zip');
        $this->server->categories()->create(['path' => 'biology', 'title' => ['en' => 'Biology']])->publications()->attach($preprint);
        $urls = $this->urls();

        foreach (['', 'about', 'search', 'preprints', 'preprints/category/biology', "preprint/view/$preprint->submission_id"] as $path) {
            foreach (['en', 'fr_CA'] as $locale) {
                $this->assertContains(rtrim("http://localhost/moss/$locale/$path", '/'), $urls);
            }
        }

        $this->assertContains($pdf, $urls);
        $this->assertNotContains($epub, $urls);
        $this->assertNotContains(Publication::query()->findOrFail($this->submission->current_publication_id)->url(), $urls);

        foreach (array_diff($urls, [$pdf]) as $url) {
            $this->guest()->get($url)->assertOk()->assertSee('<link rel="canonical" href="'.e($url).'">', false)->assertDontSee('noindex');
        }
    }

    public function test_a_closed_server_has_none(): void
    {
        $this->guest()->get('/index/sitemap')->assertOk()->assertSee('http://localhost/moss/sitemap');
        $this->guest()->get('/robots.txt')->assertOk()->assertSee('Sitemap: http://localhost/index/sitemap');
        $this->server->update(['restrict_site_access' => true]);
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
    private function fileOf(Publication $preprint, string $mimetype): string
    {
        $file = SubmissionFile::factory()->for($preprint->submission)->create(['file_stage' => FileStage::Galley]);
        $file->file->update(['mimetype' => $mimetype]);
        $galley = Galley::create(['publication_id' => $preprint->id, 'label' => $mimetype, 'locale' => 'en', 'is_approved' => true, 'seq' => 1, 'submission_file_id' => $file->submission_file_id]);

        return "http://localhost/moss/preprint/download/$preprint->submission_id/$galley->id";
    }

    private function putOnline(string $title): Publication
    {
        $preprint = Submission::factory()->create(['context_id' => $this->server->id])->currentPublication;
        $preprint->update(['title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2026-05-01', 'section_id' => $this->server->sections()->firstOrFail()->id]);

        return $preprint;
    }
}
