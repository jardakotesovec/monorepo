<?php

namespace Tests\Feature\Site;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;

/** What search engines are told about the pages. */
final class SitemapTest extends PageTestCase
{
    public function test_every_address_opens_a_page_that_calls_it_its_own(): void
    {
        $this->fill();

        $urls = $this->urls('/physics/sitemap', 'sitemap.xsd');
        $this->assertGreaterThan(30, count($urls));
        $this->assertSame($urls, array_values(array_unique($urls)));

        foreach ($urls as $url) {
            $response = $this->visit($url);
            $this->assertSame(200, $response->getStatusCode(), $url);

            if (! str_contains($url, '/article/download/')) {
                $response->assertSee('<link rel="canonical" href="'.e($url).'">', false)->assertDontSee('noindex');
            }
        }
    }

    public function test_has_the_pages_in_all_languages_and_files_once(): void
    {
        $article = $this->fill();
        $urls = $this->urls('/physics/sitemap', 'sitemap.xsd');

        foreach (['', '/about', '/history', '/issue/archive', "/article/view/$article->submission_id", '/catalog/category/stars'] as $path) {
            $this->assertContains("http://localhost/physics/en$path", $urls);
            $this->assertContains("http://localhost/physics/fr_CA$path", $urls);
        }

        $galley = $article->galleys()->firstOrFail();
        $this->assertSame(["http://localhost/physics/article/download/$article->submission_id/$galley->id"], array_values(array_filter($urls, fn (string $url) => str_contains($url, '/download/'))));
        $this->assertSame([], array_filter($urls, fn (string $url) => str_contains($url, '/about/privacy') || str_contains($url, '/login')));
    }

    public function test_leaves_out_what_a_guest_cannot_read(): void
    {
        $article = $this->fill();
        $queued = $this->article(['status' => PublicationStatus::Queued]);
        $future = $this->issue(['published' => false]);
        $urls = $this->urls('/physics/sitemap', 'sitemap.xsd');
        $this->assertNotContains("http://localhost/physics/en/article/view/$queued->submission_id", $urls);
        $this->assertNotContains("http://localhost/physics/en/issue/view/$future->id", $urls);
        $downloads = fn () => count(array_filter($this->urls('/physics/sitemap', 'sitemap.xsd'), fn (string $url) => str_contains($url, '/download/')));

        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $article->issue->update(['access_status' => IssueAccess::Subscription]);
        $this->assertSame(0, $downloads());
        $article->update(['access_status' => PublicationAccess::Open]);
        $this->assertSame(1, $downloads());

        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $urls = $this->urls('/physics/sitemap', 'sitemap.xsd');
        $this->assertContains('http://localhost/physics/en/about', $urls);
        $this->assertSame([], preg_grep('~/(article|issue|search|catalog)~', $urls));

        $this->journal->update(['about' => []]);
        $this->assertNotContains('http://localhost/physics/en/about', $this->urls('/physics/sitemap', 'sitemap.xsd'));
    }

    public function test_the_site_lists_the_journals_that_are_open(): void
    {
        Journal::factory()->create(['path' => 'closed', 'enabled' => false]);
        Journal::factory()->create(['path' => 'members', 'restrict_site_access' => true]);
        Journal::factory()->create(['path' => 'botany', 'enabled' => true]);

        $this->assertEqualsCanonicalizing(['http://localhost/physics/sitemap', 'http://localhost/botany/sitemap'], $this->urls('/index/sitemap', 'siteindex.xsd'));
        $this->visit('/closed/sitemap')->assertNotFound();
        $this->visit('/members/sitemap')->assertNotFound();
        $this->visit('/physics/sitemap/pages')->assertNotFound();
    }

    public function test_many_articles_are_in_several_parts(): void
    {
        $article = $this->article();
        $submission = $article->submission->getAttributes();
        $version = $article->fresh()->getAttributes();
        $first = $article->submission_id;

        foreach (range(1, 1000) as $number) {
            $submissions[] = [...$submission, 'submission_id' => $first + $number, 'current_publication_id' => null];
            $versions[] = [...$version, 'publication_id' => $article->id + $number, 'submission_id' => $first + $number];
        }

        $article->submission->newQuery()->insert($submissions);
        $article->newQuery()->insert($versions);
        $article->submission->newQuery()->where('submission_id', '>', $first)->update(['current_publication_id' => $article->newQuery()->getQuery()->raw('submission_id + '.($article->id - $first))]);

        $parts = ['http://localhost/physics/sitemap/pages', 'http://localhost/physics/sitemap/1', 'http://localhost/physics/sitemap/2'];
        $this->assertSame($parts, $this->urls('/physics/sitemap', 'siteindex.xsd'));
        $this->assertSame($parts, $this->urls('/index/sitemap', 'siteindex.xsd'));
        $this->assertNotContains("http://localhost/physics/en/article/view/$first", $this->urls('/physics/sitemap/pages', 'sitemap.xsd'));
        $this->assertCount(2000, $this->urls('/physics/sitemap/1', 'sitemap.xsd'));
        $this->assertCount(2, $this->urls('/physics/sitemap/2', 'sitemap.xsd'));
        $this->visit('/physics/sitemap/3')->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow_with_the_articles(): void
    {
        $this->fill();
        $this->visit('/physics/sitemap');
        $one = $this->queriesFor('/physics/sitemap');
        $this->withFile($this->article());
        $this->withFile($this->article());

        $this->assertSame($one, $this->queriesFor('/physics/sitemap'));
    }

    public function test_robots_find_the_sitemap(): void
    {
        $this->visit('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSeeText('User-agent: *')->assertSeeText('Sitemap: http://localhost/index/sitemap');

        $response = $this->visit('/physics/sitemap');
        $this->assertSame([], $response->headers->getCookies());
        $this->withHeader('If-None-Match', $response->headers->get('ETag'))->get('/physics/sitemap')->assertStatus(304);
    }

    private function fill(): Publication
    {
        Storage::fake('local');
        $this->journal->update([
            'enable_announcements' => true, 'reader_information' => ['en' => 'Read', 'fr_CA' => 'Lire'],
            'enable_enrollment_masthead' => true, 'about' => ['en' => '<p>Atoms</p>'],
        ]);
        Announcement::factory()->for($this->journal)->create(['date_posted' => now()->subDay(), 'date_expire' => null]);
        Category::factory()->for($this->journal)->create(['path' => 'stars']);
        NavigationMenuItem::factory()->for($this->journal)->create(['type' => 'NMI_TYPE_CUSTOM', 'path' => 'history']);
        $article = $this->article(['issue_id' => $this->issue()->id]);
        $this->withFile($article);

        return $article;
    }

    private function withFile(Publication $article): Galley
    {
        Storage::disk('local')->put($path = "$article->id.pdf", '%PDF');
        $file = SubmissionFile::factory()->inStage(FileStage::Galley)->create([
            'submission_id' => $article->submission_id,
            'file_id' => StoredFile::factory()->create(['path' => $path, 'mimetype' => 'application/pdf'])->file_id,
        ]);

        return Galley::factory()->for($article)->create(['submission_file_id' => $file->submission_file_id, 'url_path' => null]);
    }

    /** @return list<string> */
    private function urls(string $address, string $schema): array
    {
        $response = $this->visit($address)->assertOk()->assertHeader('Content-Type', 'text/xml; charset=utf-8');
        $this->assertSame([], XmlDocument::schemaErrors($response->getContent(), base_path("tests/fixtures/schemas/$schema")));

        return array_map(fn (\SimpleXMLElement $entry) => (string) $entry->loc, iterator_to_array(simplexml_load_string($response->getContent())->children(), false));
    }
}
