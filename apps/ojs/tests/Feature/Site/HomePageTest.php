<?php

namespace Tests\Feature\Site;

use App\Enums\IssueAccess;
use App\Events\ContentViewed;
use App\Models\Issue;
use App\Website\Blocks\Homepage\SearchBlock;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;

final class HomePageTest extends PageTestCase
{
    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::current();
        $this->journal->update(['description' => ['en' => '<p>All about <em>physics</em>.</p>']]);
    }

    public function test_a_new_journal_has_a_home_page(): void
    {
        Event::fake([ContentViewed::class]);

        $this->get('/physics')->assertOk()
            ->assertSee('<title>Physics Today</title>', false)
            ->assertSee('<h1 class="sr-only">Physics Today</h1>', false)
            ->assertSee('<p>All about <em>physics</em>.</p>', false)
            ->assertSee('<meta name="description" content="All about physics.">', false)
            ->assertSee('homepage-block-how-to-submit')
            ->assertSee('href="http://localhost/physics/en/about/submissions"', false)
            ->assertDontSee('homepage-block-issue-toc')
            ->assertDontSee('common.', false);

        Event::assertDispatched(ContentViewed::class);
        $this->get('/physics/index')->assertRedirect('http://localhost/physics/en')->assertStatus(301);
    }

    public function test_without_a_current_issue_the_latest_articles_are_shown(): void
    {
        $article = $this->article(['title' => ['en' => 'On Quarks']]);

        $this->get('/physics')->assertOk()->assertSee('homepage-block-latest-articles')->assertSee('On Quarks')->assertDontSee('article-download-button');

        $this->app->forgetScopedInstances();
        Galley::factory()->remote()->create(['publication_id' => $article->id]);
        $this->get('/physics')->assertOk()->assertSee('article-download-button');
    }

    public function test_managers_can_have_another_text_on_the_home_page_as_they_wrote_it(): void
    {
        $this->journal->update(['additional_home_content' => ['en' => '<section class="own"><iframe src="https://example.org/film"></iframe></section>']]);

        $this->get('/physics')->assertOk()
            ->assertSee('<div class="homepage-block-about-desc html-text"><section class="own"><iframe src="https://example.org/film"></iframe></section></div>', false);
    }

    public function test_it_is_there_in_every_language_of_the_journal(): void
    {
        $this->get('/physics/fr_CA')->assertOk()
            ->assertSee('<html lang="fr-CA" dir="ltr">', false)
            ->assertSee('La physique')
            ->assertSee('<link rel="canonical" href="http://localhost/physics/fr_CA">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="http://localhost/physics/en">', false)
            ->assertSee('<link rel="alternate" hreflang="x-default" href="http://localhost/physics">', false);
    }

    public function test_the_current_issue_shows_its_contents(): void
    {
        $issue = $this->currentIssue();
        $article = $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'On <i>Quarks</i>'], 'subtitle' => ['en' => 'A Study']]);
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'Not yet'], 'status' => PublicationStatus::Queued]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']]);

        $this->get('/physics')->assertOk()
            ->assertSeeInOrder(['Vol. 3 No. 2', '2025', 'The Small Ones'])
            ->assertSee('On <i>Quarks</i>: A Study', false)
            ->assertSee('Ana Silva')
            ->assertSee("href=\"http://localhost/physics/en/article/view/$article->submission_id\"", false)
            ->assertDontSee('Not yet')
            ->assertDontSee('article-download-button')
            ->assertSee('View All Issues')
            ->assertDontSee('homepage-block-latest-articles');
    }

    public function test_an_issue_that_is_not_published_is_not_there(): void
    {
        $issue = $this->currentIssue();
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'Secret']]);
        $issue->update(['published' => false]);

        $this->get('/physics')->assertOk()->assertDontSee('Secret')->assertDontSee('The Small Ones');
    }

    public function test_the_contents_can_have_galleys_with_a_padlock_for_what_must_be_paid(): void
    {
        $this->choose(['issue_toc' => 'galleys']);
        $issue = $this->currentIssue();
        Galley::factory()->remote()->create(['publication_id' => $this->article(['issue_id' => $issue->id])->id]);

        $this->get('/physics')->assertOk()->assertSee('article-download-button')->assertDontSee(__('site.noAccess'));

        $this->app->forgetScopedInstances();
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $issue->update(['access_status' => IssueAccess::Subscription]);
        $this->get('/physics')->assertOk()->assertSee(__('site.noAccess'));

        // Where signing in is enough nobody has to pay.
        $this->app->forgetScopedInstances();
        $this->journal->update(['publishing_mode' => PublishingMode::OpenAccess, 'restrict_work_access' => true]);
        $this->get('/physics')->assertOk()->assertSee(__('user.authorization.loginRequired'))->assertDontSee(__('site.noAccess'));
    }

    public function test_the_managers_choose_the_blocks_and_their_order(): void
    {
        Highlight::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Look <b>here</b>'], 'url' => 'https://example.org/look', 'url_text' => ['en' => 'Go']]);
        $announced = Announcement::factory()->create(['assoc_id' => $this->journal->id, 'title' => ['en' => 'We moved']]);
        $this->journal->update(['enable_announcements' => true, 'num_announcements_homepage' => 3]);
        // Highlights need no choice.
        $this->get('/physics')->assertOk()->assertSeeInOrder(['Look <b>here</b>', 'We moved'], false);
        foreach (['Fourth', 'Third', 'Second'] as $days => $title) {
            Announcement::factory()->create(['assoc_id' => $this->journal->id, 'title' => ['en' => "$title newest"], 'date_posted' => today()->subDays(3 - $days)]);
        }
        $this->get('/physics')->assertOk()->assertSeeInOrder(['We moved', 'Second newest', 'Third newest'])->assertDontSee('Fourth newest');
        $issue = $this->currentIssue();
        $article = $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'The newest']]);
        $category = Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Optics'], 'path' => 'optics']);
        $article->categories()->attach($category);

        $this->choose(['homepage_blocks' => [
            'homepage-blocks.search', 'homepage-blocks.highlights', 'homepage-blocks.announcement', 'homepage-blocks.recent-issues', 'homepage-blocks.issue-summary',
            'homepage-blocks.latest-articles', 'homepage-blocks.latest-articles-by-category', 'homepage-blocks.categories', 'homepage-blocks.contexts', 'gone',
        ]]);

        $response = $this->get('/physics')->assertOk()
            ->assertSee('Look <b>here</b>', false)
            ->assertSee("http://localhost/physics/en/announcement/view/$announced->id")
            ->assertSee('http://localhost/physics/en/catalog/category/optics')
            ->assertSee('http://localhost/physics/en/issue/archive')
            ->assertDontSee('homepage-block-about')
            ->assertDontSee('{$');

        preg_match_all('/homepage-block homepage-block-([a-z-]+)/', $response->content(), $blocks);
        $this->assertSame(['search', 'highlights', 'announcement', 'recent-issues', 'issue-summary', 'latest-articles', 'latest-articles-by-category', 'categories'], $blocks[1]);
    }

    public function test_each_highlight_can_be_chosen_by_a_button_with_a_name(): void
    {
        $this->choose(['homepage_blocks' => ['homepage-blocks.highlights']]);
        Highlight::factory()->create(['context_id' => $this->journal->id]);
        $this->get('/physics')->assertOk()->assertDontSee('Show slide');

        Highlight::factory()->create(['context_id' => $this->journal->id]);
        $this->get('/physics')->assertOk()->assertSeeInOrder(['Show slide 1 of 2', 'Show slide 2 of 2']);
    }

    public function test_texts_of_the_blocks_are_options_and_safe(): void
    {
        $this->choose([
            'how_to_submit_title' => ['en' => 'Write for {$journalName}'],
            'how_to_submit_text' => ['en' => '<p onclick="x()">Do<script>evil()</script></p>'],
        ]);
        $this->journal->update(['name' => ['en' => 'A <b> & B']]);

        $this->get('/physics')->assertOk()
            ->assertSee('Write for A &lt;b&gt; &amp; B', false)
            ->assertSee('<p>Do</p>', false)
            ->assertDontSee('evil', false);
    }

    public function test_more_articles_need_no_more_queries(): void
    {
        $this->choose(['issue_toc' => 'galleys', 'homepage_blocks' => ['homepage-blocks.issue-toc', 'homepage-blocks.latest-articles', 'homepage-blocks.latest-articles-by-category', 'homepage-blocks.recent-issues']]);
        $issue = $this->currentIssue();
        $category = Category::factory()->create(['context_id' => $this->journal->id]);
        $add = function () use ($issue, $category) {
            $article = $this->article(['issue_id' => $issue->id]);
            Contributor::factory()->count(2)->for($article)->create();
            Galley::factory()->count(2)->create(['publication_id' => $article->id]);
            $article->categories()->attach($category);
        };

        $add();
        $this->get('/physics');
        $one = $this->queriesFor('/physics');
        foreach (range(1, 4) as $_) {
            $add();
        }

        $this->assertSame($one, $this->queriesFor('/physics'));
        $this->assertLessThan(60, $one);
    }

    public function test_the_home_page_of_the_site_lists_the_journals(): void
    {
        Journal::factory()->create(['path' => 'chemistry', 'name' => ['en' => 'Chemistry Letters']]);
        Journal::factory()->create(['path' => 'hidden', 'name' => ['en' => 'Hidden'], 'enabled' => false]);
        $this->site->update(['title' => ['en' => 'University Press']]);
        $this->currentIssue();
        $this->journal->update(['context_thumbnail' => ['en' => ['uploadName' => 'thumb_en.png', 'altText' => 'A prism']]]);

        $this->get('/')->assertOk()
            ->assertSee('<a href="http://localhost/index/search">search all journals</a>', false)
            ->assertSee("journals/{$this->journal->id}/thumb_en.png")
            ->assertSee('alt="A prism"', false)
            ->assertSee('href="http://localhost/physics/en/issue/current"', false)
            ->assertDontSee('chemistry/en/issue/current')
            ->assertSee('<title>University Press</title>', false)
            ->assertSee('http://localhost/physics')
            ->assertSee('Chemistry Letters')
            ->assertDontSee('Hidden');
        $this->get('/index')->assertRedirect('http://localhost')->assertStatus(301);
        $this->get('/index/index')->assertRedirect('http://localhost');
        $this->get('/index/fr_CA')->assertOk()->assertSee('lang="fr-CA"', false);
    }

    public function test_a_journal_without_a_name_in_the_language_of_the_page_has_that_in_its_main_language(): void
    {
        $this->site->update(['primary_locale' => 'de', 'supported_locales' => ['de', 'en', 'fr_CA']]);
        Journal::factory()->create(['name' => ['fr_CA' => 'Physique', 'en' => 'Physics'], 'primary_locale' => 'en']);

        $this->get('/index/de')->assertOk()->assertSee('Physics Today')->assertDontSee('La physique')->assertSee('>Physics<', false)->assertDontSee('>Physique<', false);
    }

    public function test_the_site_leads_to_its_only_journal_or_to_the_chosen_one(): void
    {
        $this->get('/')->assertRedirect('http://localhost/physics/en');

        $second = Journal::factory()->create();
        $this->get('/')->assertOk();
        $this->site->update(['redirect_context_id' => $second->id]);
        $this->app->forgetScopedInstances();
        $this->get('/')->assertRedirect("http://localhost/$second->path/en");
    }

    public function test_the_style_sheet_of_the_site_is_for_all_journals_and_their_own_comes_after_it(): void
    {
        $this->site->update(['style_sheet' => ['uploadName' => 'site.css']]);
        $this->journal->update(['style_sheet' => ['uploadName' => 'own.css']]);

        $this->get('/physics')->assertOk()->assertSeeInOrder(['/site/site.css"', "/journals/{$this->journal->id}/own.css\""], false);
        Journal::factory()->create();
        $this->get('/')->assertOk()->assertSee('/site/site.css"', false)->assertDontSee('own.css');
    }

    public function test_administrators_of_a_site_without_a_journal_for_readers_come_to_the_list_of_journals(): void
    {
        $this->journal->update(['enabled' => false]);

        $this->get('/')->assertOk()->assertSee(__('site.noJournals'));
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal))->get('/')->assertOk();
        $this->flushSession()->actingAs($this->userWithRole(Role::SiteAdmin, null))->get('/')->assertRedirect('http://localhost/index/admin/contexts');
    }

    public function test_a_journal_that_is_not_enabled_is_for_its_people(): void
    {
        $this->journal->update(['enabled' => false]);

        $this->get('/physics')->assertRedirect('http://localhost/physics/en/login');
        $this->actingAs($this->userWithRole(Role::Reader, Journal::factory()->create()))->get('/physics')
            ->assertForbidden()->assertSee(__('site.journalNotEnabled'));
        $this->flushSession()->actingAs($this->userWithRole(Role::Author, $this->journal))->get('/physics')->assertOk();
        $this->flushSession()->actingAs($this->userWithRole(Role::SiteAdmin, null))->get('/physics')->assertOk();
    }

    public function test_the_site_shows_nothing_of_journals_that_are_not_open_to_everybody(): void
    {
        app(PluginManager::class)->settings('eidos', null)->update(['homepage_blocks' => ['homepage-blocks.latest-articles', 'homepage-blocks.recent-issues']]);
        $publish = function (string $title, array $attributes): void {
            $journal = Journal::factory()->create($attributes);
            $issue = Issue::factory()->published()->for($journal)->create(['title' => ['en' => "Issue $title"], 'show_title' => true]);
            Submission::factory()->for($journal)->create()->currentPublication()->firstOrFail()
                ->update(['title' => ['en' => "Article $title"], 'status' => PublicationStatus::Published, 'date_published' => now(), 'issue_id' => $issue->id]);
        };
        $publish('for all', []);
        $publish('of a closed journal', ['restrict_site_access' => true]);
        $publish('of a journal elsewhere', ['path' => 'elsewhere', 'publishing_mode' => PublishingMode::None]);

        $this->get('/')->assertOk()
            ->assertSee('Article for all')->assertSee('Issue for all')
            ->assertDontSee('of a closed journal')->assertDontSee('of a journal elsewhere');
        $this->get('/elsewhere')->assertOk()->assertDontSee('Article of a journal elsewhere');
    }

    public function test_a_journal_can_want_its_readers_to_sign_in(): void
    {
        $this->journal->update(['restrict_site_access' => true]);

        $this->get('/physics')->assertRedirect('http://localhost/physics/en/login');
        $this->actingAs($this->userWithRole(Role::Reader, Journal::factory()->create()))->get('/physics')->assertOk();
    }

    /** @return list<array{int, int|null}> */
    public static function counts(): array
    {
        return [[0, null], [10, null], [11, 10], [100, 90], [101, 100], [1000, 900], [1234, 1000], [25000, 20000]];
    }

    #[DataProvider('counts')]
    public function test_the_number_of_articles_is_never_more_than_there_are(int $count, ?int $shown): void
    {
        $this->assertSame($shown, SearchBlock::roundedDown($count));
    }

    private function currentIssue(): Issue
    {
        return tap($this->issue(), fn (Issue $issue) => $this->journal->update(['current_issue_id' => $issue->id]));
    }
}
