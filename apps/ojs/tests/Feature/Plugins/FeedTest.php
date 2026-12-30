<?php

namespace Tests\Feature\Plugins;

use AnnouncementFeed\AnnouncementFeed;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Publication;
use Pkp\Core\Plugins\PluginManager;
use Tests\Feature\Site\PageTestCase;
use WebFeed\Ojs\ArticleFeed;

/** The feeds of articles and announcements, at the addresses that readers subscribed to years ago. */
#[CoversClass(ArticleFeed::class)]
#[CoversClass(AnnouncementFeed::class)]
final class FeedTest extends PageTestCase
{
    private const string ARTICLES = '/physics/en/gateway/plugin/WebFeedGatewayPlugin';

    private const string ANNOUNCEMENTS = '/physics/en/gateway/plugin/AnnouncementFeedGatewayPlugin';

    /** @return array<string, array{string, string, string}> */
    public static function formats(): array
    {
        return [
            'Atom' => ['atom', 'application/atom+xml; charset=utf-8', 'a:entry'],
            'RSS 2' => ['rss2', 'application/rss+xml; charset=utf-8', 'channel/item'],
            'RSS 1' => ['rss', 'application/rdf+xml; charset=utf-8', 'r:item'],
        ];
    }

    #[DataProvider('formats')]
    public function test_has_the_articles_that_changed_last_first(string $format, string $type, string $entries): void
    {
        $first = $this->fullArticle();
        $second = $this->article(['title' => ['en' => 'Second']]);
        $first->submission->update(['last_modified' => now()->subDay()]);
        $second->submission->update(['last_modified' => now()]);
        $this->article(['title' => ['en' => 'Secret'], 'status' => PublicationStatus::Queued]);

        $response = $this->visit(self::ARTICLES."/$format")->assertOk()->assertHeader('Content-Type', $type);
        $xpath = $this->read($response->getContent());

        $this->assertSame(['Second', 'Salt & <Pepper>'], $this->texts($xpath, "/*/$entries/*[local-name() = 'title']"));
        $this->assertStringContainsString('<em>Dirt</em>', implode($this->texts($xpath, "/*/$entries/*[local-name() = 'summary' or local-name() = 'description']")));
        $response->assertDontSee('alert(1)', false)->assertSee(url("physics/en/article/view/$first->submission_id"), false)->assertSee('Lise Meitner');
    }

    public function test_rss_2_names_the_authors_with_their_roles_as_lists_do(): void
    {
        $article = $this->article();
        $role = ContributorRole::factory()->for($this->journal)->create(['name' => ['en' => 'Translator']]);
        foreach ([['Lise', 'Meitner', true], ['Otto', 'Hahn', true], ['Fritz', 'Hidden', false]] as [$given, $family, $isListed]) {
            $person = Contributor::factory()->for($article)->create(['given_name' => ['en' => $given], 'family_name' => ['en' => $family], 'include_in_browse' => $isListed]);
            $family === 'Hahn' ? $person->roles()->attach($role) : null;
        }

        $xpath = $this->read($this->visit(self::ARTICLES.'/rss2')->assertOk()->getContent());
        $this->assertSame(['Lise Meitner; Otto Hahn (Translator)'], $this->texts($xpath, "//item/*[local-name() = 'creator']"));
    }

    public function test_atom_has_what_the_standard_requires(): void
    {
        $article = $this->fullArticle();
        $xpath = $this->read($this->visit(self::ARTICLES.'/atom')->getContent());

        foreach (['/a:feed', '/a:feed/a:entry'] as $place) {
            foreach (['id', 'title', 'updated', 'author/a:name', "link[@rel='alternate']"] as $element) {
                $this->assertGreaterThan(0, $xpath->query("$place/a:$element")->length, "$place/a:$element");
            }
        }

        $this->assertSame([url('physics/en/article/view/'.$article->submission_id)], $this->texts($xpath, '//a:entry/a:id'));
        $this->assertSame('http://localhost/physics/en/gateway/plugin/WebFeedGatewayPlugin/atom', $xpath->evaluate('string(/a:feed/a:link[@rel="self"]/@href)'));
        $this->assertSame(['Copyright (c) 2025 The Authors'], $this->texts($xpath, '//a:entry/a:rights'));
        $this->assertContains('radium', array_map(fn ($node) => $node->value, iterator_to_array($xpath->query('//a:category/@term'))));
    }

    public function test_rss_1_lists_its_items_and_has_the_details_for_libraries(): void
    {
        $article = $this->fullArticle();
        $xpath = $this->read($this->visit(self::ARTICLES.'/rss')->getContent());
        $url = url("physics/en/article/view/$article->submission_id");

        $this->assertSame($url, $xpath->evaluate('string(//r:items/rdf:Seq/rdf:li/@rdf:resource)'));
        $this->assertSame($url, $xpath->evaluate('string(//r:item/@rdf:about)'));
        $this->assertSame(['12'], $this->texts($xpath, '//prism:startingPage'));
        $this->assertSame(['19'], $this->texts($xpath, '//prism:endingPage'));
    }

    public function test_can_have_the_current_issue_instead_in_its_order(): void
    {
        $this->configure('web-feed', ['display_items' => 'issue']);
        $this->assertSame([], $this->titles(self::ARTICLES.'/atom'));

        $issue = $this->issue();
        $this->journal->update(['current_issue_id' => $issue->id]);
        $this->article(['title' => ['en' => 'B'], 'issue_id' => $issue->id, 'seq' => 2]);
        $this->article(['title' => ['en' => 'A'], 'issue_id' => $issue->id, 'seq' => 1]);
        $this->article(['title' => ['en' => 'Elsewhere']]);

        $this->assertSame(['A', 'B'], $this->titles(self::ARTICLES.'/atom'));

        $issue->update(['published' => false]);
        $this->assertSame([], $this->titles(self::ARTICLES.'/atom'));
    }

    public function test_settings_limit_the_number_and_put_terms_into_the_text(): void
    {
        $this->fullArticle();
        $this->article();
        $this->configure('web-feed', ['recent_items' => 1]);
        $this->assertCount(1, $this->titles(self::ARTICLES.'/atom'));

        $this->configure('web-feed', ['recent_items' => 30, 'include_identifiers' => true]);
        $this->visit(self::ARTICLES.'/atom')->assertSee('Keywords: radium, R&amp;amp;D', false);
    }

    public function test_the_number_of_queries_does_not_grow_with_the_articles(): void
    {
        $this->fullArticle();
        // The first request also remembers what does not change.
        $this->visit(self::ARTICLES.'/atom');
        $one = $this->queriesFor(self::ARTICLES.'/atom');
        $this->fullArticle();
        $this->fullArticle();

        $this->assertSame($one, $this->queriesFor(self::ARTICLES.'/atom'));
    }

    public function test_is_not_there_when_there_is_nothing_to_follow(): void
    {
        $this->visit(self::ARTICLES.'/json')->assertNotFound();
        $this->visit(self::ANNOUNCEMENTS.'/atom')->assertNotFound();

        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $this->visit(self::ARTICLES.'/atom')->assertForbidden();

        $this->journal->update(['publishing_mode' => PublishingMode::OpenAccess]);
        app(PluginManager::class)->settings('web-feed', $this->journal)->setEnabled(false);
        $this->visit(self::ARTICLES.'/atom')->assertNotFound();
        $this->visit('/physics/en')->assertDontSee('WebFeedGatewayPlugin', false);
    }

    #[DataProvider('formats')]
    public function test_has_the_announcements_that_are_current(string $format, string $type, string $entries): void
    {
        $this->journal->update(['enable_announcements' => true]);
        $announce = fn (string $title, array $dates) => Announcement::factory()->for($this->journal)->create(['title' => ['en' => $title], 'description' => ['en' => '<p>More</p>'], ...$dates]);
        $announce('Older & wiser', ['date_posted' => now()->subDays(3), 'date_expire' => null]);
        $announce('Newer', ['date_posted' => now()->subDay(), 'date_expire' => now()->addDay()]);
        $announce('Over', ['date_posted' => now()->subDays(9), 'date_expire' => now()->subDays(2)]);
        $announce('Not yet', ['date_posted' => now()->addDay(), 'date_expire' => null]);

        $response = $this->visit(self::ANNOUNCEMENTS."/$format")->assertOk()->assertHeader('Content-Type', $type);

        $this->assertSame(['Newer', 'Older & wiser'], $this->texts($this->read($response->getContent()), "/*/$entries/*[local-name() = 'title']"));
    }

    public function test_pages_tell_where_the_feeds_are(): void
    {
        $this->journal->update(['enable_announcements' => true]);
        $articles = 'href="http://localhost'.self::ARTICLES.'/atom"';
        $announcements = 'href="http://localhost'.self::ANNOUNCEMENTS.'/rss2"';

        $this->visit('/physics/en')->assertSee($articles, false)->assertSee($announcements, false);
        $this->visit('/physics/en/issue/archive')->assertSee($articles, false)->assertDontSee($announcements, false);
        $this->visit('/physics/en/announcement')->assertDontSee($articles, false)->assertSee($announcements, false);
        $this->visit('/physics/en/about')->assertDontSee($articles, false);

        $this->configure('web-feed', ['display_page' => 'all']);
        $this->visit('/physics/en/about')->assertSee($articles, false);

        $this->configure('web-feed', ['display_page' => 'issue']);
        $this->visit('/physics/en')->assertDontSee($articles, false);
    }

    public function test_a_journal_for_its_readers_only_does_not_tell_others(): void
    {
        $this->journal->update(['restrict_site_access' => true]);

        $this->visit(self::ARTICLES.'/atom')->assertRedirect();
    }

    public function test_what_was_never_chosen_is_the_latest_articles(): void
    {
        DB::table('plugin_settings')->insert([
            'plugin_name' => 'webfeedplugin', 'context_id' => $this->journal->id, 'setting_name' => 'displayItems', 'setting_value' => '1', 'setting_type' => 'bool',
        ]);

        (require base_path('vendor/pkp/plugins/web-feed/database/migrations/2026_02_04_000801_correct_items_of_web_feeds.php'))->up();

        $this->assertSame('recent', DB::table('plugin_settings')->where('setting_name', 'displayItems')->value('setting_value'));
    }

    private function fullArticle(): Publication
    {
        $article = $this->article([
            'title' => ['en' => 'Salt &amp; &lt;Pepper&gt;'], 'subtitle' => ['en' => 'A Study'],
            'abstract' => ['en' => '<p><em>Dirt</em><script>alert(1)</script></p>'],
            'keywords' => ['en' => [['name' => 'radium'], ['name' => 'R&D']]],
            'copyright_holder' => ['en' => 'The Authors'], 'copyright_year' => 2025, 'pages' => '12-19',
        ]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner']]);

        return $article;
    }

    /** @param array<string, mixed> $settings */
    private function configure(string $plugin, array $settings): void
    {
        app(PluginManager::class)->settings($plugin, $this->journal)->update($settings);
    }

    private function read(string $xml): DOMXPath
    {
        $document = new DOMDocument;
        $this->assertTrue($document->loadXML($xml));
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('a', 'http://www.w3.org/2005/Atom');
        $xpath->registerNamespace('r', 'http://purl.org/rss/1.0/');
        $xpath->registerNamespace('rdf', 'http://www.w3.org/1999/02/22-rdf-syntax-ns#');
        $xpath->registerNamespace('prism', 'http://prismstandard.org/namespaces/1.2/basic/');

        return $xpath;
    }

    /** @return list<string> */
    private function texts(DOMXPath $xpath, string $query): array
    {
        return array_map(fn ($node) => $node->textContent, iterator_to_array($xpath->query($query), false));
    }

    /** @return list<string> */
    private function titles(string $url): array
    {
        return $this->texts($this->read($this->visit($url)->assertOk()->getContent()), '//a:entry/a:title');
    }
}
