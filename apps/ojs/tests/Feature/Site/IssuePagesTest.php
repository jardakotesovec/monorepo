<?php

namespace Tests\Feature\Site;

use App\Enums\IssueAccess;
use App\Enums\PaymentType;
use App\Events\ContentViewed;
use App\Models\Issue;
use App\Models\IssueGalley;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Section;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;

final class IssuePagesTest extends PageTestCase
{
    public function test_an_issue_has_a_page_with_its_contents(): void
    {
        Event::fake([ContentViewed::class]);
        $issue = $this->issue(['description' => ['en' => '<p>All <em>about</em> quarks</p>'], 'cover_image' => ['en' => 'cover.png'], 'cover_image_alt_text' => ['en' => 'A quark']]);
        $article = $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'On Quarks']]);
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'Not yet'], 'status' => PublicationStatus::Scheduled]);

        $this->visit("/physics/issue/view/$issue->id")->assertOk()
            ->assertSee("<link rel=\"canonical\" href=\"http://localhost/physics/en/issue/view/$issue->id\">", false)
            ->assertSee('<meta name="description" content="All about quarks">', false)
            ->assertSee('<p>All <em>about</em> quarks</p>', false)
            ->assertSee('alt="A quark"', false)
            ->assertSee("http://localhost/physics/en/article/view/$article->submission_id")
            ->assertDontSee('Not yet')
            ->assertDontSee(__('plugins.themes.eidos.issue.preview'));
        Event::assertDispatched(ContentViewed::class, 1);
    }

    public function test_a_section_can_leave_out_the_authors_and_articles_have_their_pages(): void
    {
        $issue = $this->issue();
        $editorials = Section::factory()->for($this->journal)->create(['title' => ['en' => 'Editorials'], 'hide_author' => true]);
        $role = ContributorRole::factory()->for($this->journal)->create();
        foreach ([[$editorials->id, 'Silva', '1'], [Section::factory()->for($this->journal)->create()->id, 'Tremblay', '3-19']] as [$section, $name, $pages]) {
            $article = $this->article(['issue_id' => $issue->id, 'section_id' => $section, 'pages' => $pages]);
            $author = Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Kim'], 'family_name' => ['en' => $name]]);
            $author->roles()->attach($role);
            Contributor::factory()->for($article)->create(['family_name' => ['en' => 'Unlisted'], 'include_in_browse' => false]);
        }

        $this->visit("/physics/issue/view/$issue->id")->assertOk()
            ->assertSee('Editorials')
            ->assertDontSee('Silva')
            ->assertSee('Kim Tremblay (Author)')
            ->assertDontSee('Unlisted')
            ->assertSee('<bdi dir="ltr">3-19</bdi>', false);
    }

    public function test_texts_in_another_language_than_the_page_say_so(): void
    {
        $this->journal->update(['supported_locales' => ['en', 'fr_CA', 'ar']]);
        $issue = $this->issue(['title' => ['en' => 'Who is small?', 'fr_CA' => 'Qui est petit?'], 'description' => ['en' => '<p>All about quarks.</p>']]);
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'On <i>Quarks</i>?']]);

        $this->visit("/physics/ar/issue/view/$issue->id")->assertOk()
            ->assertSee('<bdi lang="en" dir="ltr">Who is small?</bdi>', false)
            ->assertSee('<div lang="en" dir="ltr"><p>All about quarks.</p></div>', false)
            ->assertSee('<bdi lang="en" dir="ltr">On <i>Quarks</i>?</bdi>', false);
        $this->visit("/physics/fr_CA/issue/view/$issue->id")->assertOk()
            ->assertSee('Qui est petit?')
            ->assertDontSee('<bdi lang="fr-CA"', false);
        $this->visit("/physics/en/issue/view/$issue->id")->assertOk()->assertDontSee('<bdi lang="en"', false);
    }

    public function test_the_current_issue_leads_to_its_page(): void
    {
        $this->visit('/physics/issue/current')->assertOk()->assertSee(__('current.noCurrentIssueDesc'))->assertSee('noindex');

        $issue = $this->issue(['url_path' => 'small']);
        $this->journal->update(['current_issue_id' => $issue->id]);
        foreach (['/physics/issue/current', '/physics/issue'] as $url) {
            $this->visit($url)->assertRedirect('http://localhost/physics/en/issue/view/small');
        }
        $this->visit('/physics/issue/index')->assertRedirect('http://localhost/physics/en/issue/current');
        $this->visit('/physics/issue/view/small')->assertOk();
        $this->visit("/physics/issue/view/$issue->id")->assertOk()->assertSee('<link rel="canonical" href="http://localhost/physics/en/issue/view/small">', false);
    }

    public function test_an_issue_that_is_not_published_is_only_for_those_who_work_on_it(): void
    {
        $issue = $this->issue(['published' => false, 'date_published' => null]);
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'Coming soon'], 'status' => PublicationStatus::Scheduled]);
        $url = "/physics/issue/view/$issue->id";

        $this->visit($url)->assertNotFound()->assertDontSee('The Small Ones');
        $this->visit($url, $this->userWithRole(Role::Author, $this->journal))->assertNotFound();
        $this->visit($url, $this->userWithRole(Role::Manager, Journal::factory()->create()))->assertNotFound();
        $this->visit($url, $this->userWithRole(Role::Manager, $this->journal))->assertOk()
            ->assertSee(__('plugins.themes.eidos.issue.preview'))
            ->assertSee('Coming soon')
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_issues_of_other_journals_are_not_found(): void
    {
        $issue = Issue::factory()->published()->create(['url_path' => 'theirs']);

        $this->visit("/physics/issue/view/$issue->id")->assertNotFound();
        $this->visit('/physics/issue/view/theirs')->assertNotFound();
        $this->visit('/physics/issue/view/99999999999999999999')->assertNotFound();
    }

    public function test_a_journal_that_publishes_elsewhere_shows_none(): void
    {
        $issue = $this->issue();
        $this->journal->update(['publishing_mode' => PublishingMode::None]);

        foreach (["view/$issue->id", 'archive', 'current'] as $page) {
            $this->visit("/physics/issue/$page")->assertForbidden()->assertSee(__('site.contentNotOnline'));
        }
        $this->visit("/physics/issue/view/$issue->id", $this->userWithRole(Role::Manager, $this->journal))->assertOk();
    }

    public function test_the_name_of_an_issue_is_no_markup(): void
    {
        $issue = $this->issue(['show_title' => true, 'show_volume' => false, 'show_number' => false, 'show_year' => false, 'title' => ['en' => 'Tides & <Reefs>']]);

        $this->visit("/physics/issue/view/$issue->id")->assertOk()
            ->assertSee('<title>Tides &amp; &lt;Reefs&gt; | ', false)
            ->assertDontSee('&amp;amp;', false);
    }

    public function test_the_archive_has_all_published_issues(): void
    {
        $this->visit('/physics/issue/archive')->assertOk()->assertSee(__('current.noCurrentIssueDesc'));

        $this->journal->update(['items_per_page' => 2, 'name' => ['en' => 'A <b> & B']]);
        foreach ([2021, 2022, 2023] as $year) {
            $this->issue(['year' => $year, 'date_published' => "$year-05-01", 'title' => ['en' => "Of $year"], 'description' => ['en' => "<p>Text of $year</p>"]]);
        }
        $this->issue(['published' => false, 'title' => ['en' => 'Secret']]);

        $this->visit('/physics/issue/archive')->assertOk()
            ->assertSeeInOrder(['Of 2023', 'Text of 2023', 'Of 2022'])
            ->assertSee('Showing 1-2 of 3 issues of <strong>A &lt;b&gt; &amp; B</strong>', false)
            ->assertSee('href="http://localhost/physics/en/issue/archive/2"', false)
            ->assertDontSee('Of 2021')
            ->assertDontSee('Secret');
        $this->visit('/physics/issue/archive/2')->assertOk()->assertSee('Of 2021')->assertSee('Page 2')
            ->assertSee('<link rel="canonical" href="http://localhost/physics/en/issue/archive/2">', false);
        $this->visit('/physics/issue/archive/3')->assertNotFound();
        $this->visit('/physics/issue/archive/x')->assertNotFound();
    }

    #[DataProvider('layouts')]
    public function test_the_archive_has_layouts(string $layout): void
    {
        $this->issue();
        $this->choose(['issue_archives' => $layout]);

        $this->visit('/physics/issue/archive')->assertOk()->assertSee("page-issues-$layout");
    }

    /** @return list<array{string}> */
    public static function layouts(): array
    {
        return [['default'], ['covers'], ['list']];
    }

    public function test_a_pdf_of_an_issue_opens_in_the_page_and_counts_when_it_is_sent(): void
    {
        $galley = $this->galley($this->issue(['url_path' => 'small']));
        Event::fake([ContentViewed::class]);

        $this->visit("/physics/issue/view/small/$galley->id")->assertOk()
            ->assertSee('viewer.html?file='.urlencode("http://localhost/physics/en/issue/download/small/$galley->id?inline=1"), false)
            ->assertSee('href="http://localhost/physics/en/issue/view/small"', false);
        app(PluginManager::class)->settings('pdf-viewer', $this->journal)->setEnabled(false);
        $this->visit("/physics/issue/view/small/$galley->id")->assertRedirect("http://localhost/physics/en/issue/download/small/$galley->id");
        Event::assertNotDispatched(ContentViewed::class);

        $this->visit("/physics/issue/download/small/$galley->id")->assertOk()->assertDownload('whole.pdf')->assertStreamedContent('%PDF');
        $this->visit("/physics/issue/download/small/$galley->id?inline=1")->assertOk()->assertHeader('Content-Disposition', 'inline; filename=whole.pdf');
        Event::assertDispatched(ContentViewed::class, 2);
        $this->withHeader('Range', 'bytes=1-3')->visit("/physics/issue/download/small/$galley->id?inline=1")->assertStatus(206);
        Event::assertDispatched(ContentViewed::class, 2);
        $this->withoutHeader('Range');
        $this->visit('/physics/issue/view/small/999')->assertNotFound();
    }

    public function test_other_files_of_an_issue_are_saved(): void
    {
        $galley = $this->galley($this->issue(['url_path' => 'small']), 'application/epub+zip');

        $this->visit("/physics/issue/view/small/$galley->id")->assertRedirect("http://localhost/physics/en/issue/download/small/$galley->id");
    }

    public function test_files_of_an_unpublished_issue_are_not_found(): void
    {
        $galley = $this->galley($issue = $this->issue(['published' => false]));

        foreach (['view', 'download'] as $page) {
            $this->visit("/physics/issue/$page/$issue->id/$galley->id")->assertNotFound();
            $this->visit("/physics/issue/$page/$issue->id/$galley->id", $this->userWithRole(Role::Author, $this->journal))->assertNotFound();
            $this->visit("/physics/issue/$page/$issue->id/$galley->id", $this->userWithRole(Role::Manager, $this->journal))->assertOk();
        }
    }

    public function test_who_has_to_pay_is_told_how(): void
    {
        $galley = $this->galley($issue = $this->issue(['access_status' => IssueAccess::Subscription]));
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $reader = $this->userWithRole(Role::Reader, $this->journal);

        foreach (['view', 'download'] as $page) {
            $this->visit("/physics/issue/$page/$issue->id/$galley->id")->assertForbidden()
                ->assertSee(__('plugins.themes.eidos.issue.locked'))
                ->assertSee("http://localhost/physics/en/login?source=%2Fphysics%2Fen%2Fissue%2F$page%2F$issue->id%2F$galley->id")
                ->assertDontSee('/issue/buy/');
        }

        $this->journal->update(['payments_enabled' => true, 'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'By bank', 'currency' => 'EUR', 'purchase_issue_fee' => 12.5]);
        $this->visit("/physics/issue/view/$issue->id/$galley->id", $reader)->assertForbidden()
            ->assertSee("(EUR\u{A0}12.50)")
            ->assertSee("action=\"http://localhost/physics/en/issue/buy/$issue->id\"", false)
            ->assertSee('http://localhost/physics/en/about/subscriptions');
        $this->assertDatabaseEmpty('queued_payments');

        $this->post("/physics/issue/buy/$issue->id")->assertRedirect('http://localhost/physics/en/payment/pay/'.OpenPayment::sole()->id);
        $this->assertSame([PaymentType::PurchaseIssue, $issue->id, $reader->id], [OpenPayment::sole()->payment_type, OpenPayment::sole()->assoc_id, OpenPayment::sole()->user_id]);
    }

    public function test_only_signed_in_readers_buy_and_only_what_costs_something(): void
    {
        $issue = $this->issue();

        $this->post("/physics/issue/buy/$issue->id")->assertRedirect('http://localhost/physics/en/login');
        $this->actingAs($this->userWithRole(Role::Reader, $this->journal))
            ->post("/physics/issue/buy/$issue->id")->assertRedirect("http://localhost/physics/en/issue/view/$issue->id")->assertSessionHas('error');
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_a_journal_can_want_readers_to_sign_in_for_full_texts(): void
    {
        $galley = $this->galley($issue = $this->issue());
        $this->journal->update(['restrict_work_access' => true]);

        $this->visit("/physics/issue/view/$issue->id/$galley->id")->assertRedirect('http://localhost/physics/en/login');
        $this->visit("/physics/issue/view/$issue->id/$galley->id", $this->userWithRole(Role::Reader, $this->journal))->assertOk();
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $this->choose(['issue_toc' => 'galleys']);
        $issue = $this->issue();
        $add = function () use ($issue) {
            $article = $this->article(['issue_id' => $issue->id]);
            Contributor::factory()->count(2)->for($article)->create();
            Galley::factory()->count(2)->create(['publication_id' => $article->id]);
            $this->issue(['cover_image' => ['en' => 'cover.png']]);
        };

        $add();
        $this->queriesFor("/physics/issue/view/$issue->id");
        $before = [$this->queriesFor("/physics/issue/view/$issue->id"), $this->queriesFor('/physics/issue/archive')];
        array_map($add, range(1, 4));

        $this->assertSame($before, [$this->queriesFor("/physics/issue/view/$issue->id"), $this->queriesFor('/physics/issue/archive')]);
        $this->assertLessThan(45, max($before));
    }

    private function galley(Issue $issue, string $type = 'application/pdf'): IssueGalley
    {
        Storage::fake('local');
        $galley = IssueGalley::factory()->for($issue)->create();
        $galley->file->update(['original_file_name' => 'whole.pdf', 'file_type' => $type]);
        Storage::disk('local')->put($galley->file->path(), '%PDF');

        return $galley;
    }
}
