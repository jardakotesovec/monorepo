<?php

namespace Tests\Feature\Site;

use App\Enums\PaymentType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Payments\FulfillPayment;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\NavigationDefaults;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Payments\ManualPayment;
use Pkp\Core\Payments\Price;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;

/** What only the default theme shows on the pages of a journal. The pages of all applications are in its own tests. */
final class DefaultThemeTest extends PageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->update(['theme_plugin_path' => 'default']);
    }

    public function test_the_comments_of_each_version_are_by_themselves(): void
    {
        $this->journal->update(['enable_public_comments' => true, 'items_per_page' => 2]);
        $article = $this->article(['version_major' => 1, 'version_minor' => 0]);
        $newest = $this->nextVersion($article);
        $this->comments($article, 'Old');
        $this->comments($newest, 'First', 'Second', 'Third');
        $url = "/physics/article/view/$article->submission_id";

        $page = $this->visit($url)->assertOk();
        $page->assertSeeTextInOrder(['(3)', 'Third', 'Second', __('userComment.showMore', ['count' => 1]), '(1)', __('userComment.discussionClosed'), 'Old'])->assertDontSeeText('First');
        $page->assertSee('commentsPage=2')->assertSeeText('All Comments (4)')->assertSee('/physics/en/login?source=', false)->assertDontSee('<textarea', false);

        // Who signs in comes back to the comments.
        $page->assertSee('%23public-comments', false);

        // The next page has the ones before as well.
        $this->visit("$url?commentsPage=2")->assertSeeTextInOrder(['Third', 'Second', 'First', 'Old'])->assertDontSee('commentsPage=3');
        $this->visit($url, $this->userWithRole(Role::Reader, $this->journal))->assertSee('id="new-comment"', false);
    }

    public function test_the_writer_of_a_comment_hears_what_became_of_it(): void
    {
        $this->journal->update(['enable_public_comments' => true]);
        $article = $this->article();
        $this->comments($article, 'Mine');
        $comment = UserComment::query()->with('user')->sole();
        $url = "/physics/article/view/$article->submission_id";

        $this->visit($url, $comment->user)->assertSeeText('Mine')->assertDontSeeText(__('userComment.awaitingApprovalNotice'));
        $comment->forceFill(['is_approved' => false, 'approved_at' => null, 'approved_by_user_id' => null])->save();
        $this->visit($url, $comment->user)->assertSeeText(__('userComment.awaitingApprovalNotice'))->assertDontSeeText(__('userComment.hiddenNotice'));
        $comment->forceFill(['approved_by_user_id' => $this->userWithRole(Role::Manager, $this->journal)->id])->save();
        $this->visit($url, $comment->user)->assertSeeText(__('userComment.hiddenNotice'))->assertDontSeeText(__('userComment.awaitingApprovalNotice'));
    }

    public function test_the_number_of_new_notifications_is_beside_the_name_and_beside_the_dashboard(): void
    {
        array_map(app(NavigationDefaults::class)->create(...), [null, $this->journal]);
        Site::current()->update(['theme_plugin_path' => 'default']);
        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        // One of the two shows, depending on the width of the screen.
        $numbers = function (string $path, User $user): array {
            preg_match_all('~<span class="task_count">(\d+)</span>~', (string) $this->visit($path, $user)->assertOk()->getContent(), $found);

            return $found[1];
        };

        $this->assertSame(['0', '0'], $numbers('/physics', $editor));
        UserNotification::factory()->create(['user_id' => $editor->id, 'type' => NotificationType::NewTask, 'date_read' => null]);
        $this->assertSame(['1', '1'], $numbers('/physics', $editor));
        $this->assertSame([], $numbers('/', $editor));
        $this->assertSame([], $numbers('/physics', $this->userWithRole(Role::Reader, $this->journal)));
        $this->assertSame(['0', '0'], $numbers('/', $this->userWithRole(Role::SiteAdmin, null)));
    }

    public function test_a_link_speaks_of_a_subscription_only_where_one_is_needed(): void
    {
        $article = $this->article();
        Galley::factory()->create(['publication_id' => $article->id]);
        $url = "/physics/article/view/$article->submission_id";
        $this->journal->update(['restrict_work_access' => true, 'publishing_mode' => PublishingMode::OpenAccess]);

        $this->visit($url)->assertSee('obj_galley_link', false)->assertDontSee('restricted', false)->assertDontSeeText(__('reader.subscriptionAccess'));
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->visit($url)->assertSee('restricted', false)->assertSeeText(__('reader.subscriptionAccess'));
        $this->journal->update(['restrict_work_access' => false]);
        $this->visit($url)->assertSee('restricted', false)->assertSeeText(__('reader.subscriptionAccess'));
    }

    public function test_a_version_of_the_same_day_is_an_update(): void
    {
        $article = $this->article(['version_major' => 1, 'version_minor' => 0, 'date_published' => '2025-03-01']);
        $url = "/physics/article/view/$article->submission_id";
        $this->visit($url)->assertOk()->assertDontSeeText('Updated on');

        $this->nextVersion($article)->update(['date_published' => '2025-03-01']);
        $this->visit($url)->assertOk()->assertSeeText('Updated on');
        $this->visit("$url/version/$article->id")->assertOk()->assertDontSeeText('Updated on');
    }

    public function test_an_article_with_little_has_no_empty_headings(): void
    {
        $article = $this->article();
        $url = "/physics/article/view/$article->submission_id";
        $this->visit($url)->assertOk()->assertSee('<section class="item authors">', false)->assertDontSeeText('Authors')->assertDontSeeText('License')->assertDontSee('id="public-comments"', false);

        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']]);
        $article->update(['license_url' => 'https://creativecommons.org/licenses/by-nc/4.0/', 'copyright_holder' => ['en' => 'Ana Silva'], 'copyright_year' => 2025]);
        $this->visit($url)->assertSeeTextInOrder(['Authors', 'Ana Silva', 'License'])->assertSee('alt="CC BY-NC 4.0"', false)->assertDontSee('i.creativecommons.org');
    }

    /** Each part has its own condition in the view. */
    public function test_the_page_of_an_article_shows_what_there_is(): void
    {
        $article = $this->article();
        $url = "/physics/article/view/$article->submission_id";
        $parts = [
            '<div class="item cover_image">', '<section class="item doi">', '<section class="item keywords">', '<div class="item issue">', 'catalog/category/salt"',
            'id="data-availability-statement"', 'id="funding-statement"', 'id="funding-data"', '<div class="item copyright">', '<div class="value">e7</div>', '>Vol. 3 No. 2 (2025): The Small Ones</a>',
        ];
        $shown = fn (?User $reader = null) => array_values(array_filter($parts, fn (string $part) => str_contains((string) $this->visit($url, $reader)->assertOk()->getContent(), $part)));

        // It has a section.
        $this->assertSame(['<div class="item issue">'], $shown());

        $article->update([
            'issue_id' => $this->issue()->id, 'article_number' => 'e7', 'keywords' => ['en' => ['Salt']], 'license_url' => 'https://example.org/licence',
            'cover_image' => ['en' => ['uploadName' => 'salt.png', 'altText' => 'Salt']], 'doi_id' => Doi::factory()->for($this->journal)->create()->id,
            'data_availability' => ['en' => '<p>On request.</p>'], 'funding_statement' => ['en' => '<p>By the sea.</p>'],
        ]);
        $article->categories()->attach(Category::factory()->count(2)->sequence(['path' => 'salt'], ['path' => 'water'])->create(['context_id' => $this->journal->id]));
        Funder::factory()->for($article->submission)->create();
        $this->assertSame($parts, $shown());

        // Readers do not hear of an issue that is not out. Who works on it does, before the article is.
        $issue = $parts[array_key_last($parts)];
        $article->issue()->update(['published' => false]);
        $this->assertNotContains($issue, $shown());
        $article->update(['status' => PublicationStatus::Scheduled]);
        $this->assertContains($issue, $shown($this->userWithRole(Role::Manager, $this->journal)));
    }

    /** The links around them need a name. */
    public function test_covers_without_a_text_are_named_after_what_they_lead_to(): void
    {
        $issue = $this->issue(['cover_image' => ['en' => 'issue.png']]);
        $this->article(['issue_id' => $issue->id, 'title' => ['en' => '<i>Salt</i> & water'], 'cover_image' => ['en' => ['uploadName' => 'salt.png', 'altText' => '']]]);

        $this->visit("/physics/issue/view/$issue->id")->assertOk()->assertSee('alt="Salt &amp; water"', false);
        $this->visit('/physics/issue/archive')->assertOk()->assertSee('alt="Vol. 3 No. 2 (2025): The Small Ones"', false);
    }

    public function test_categories_are_in_the_order_of_the_alphabet(): void
    {
        $article = $this->article();
        $titles = [['en' => 'Zoology'], ['en' => 'Écologie'], ['fr_CA' => 'Without English'], ['en' => 'Part 10'], ['en' => 'atoms'], ['en' => 'Part 2']];
        $article->categories()->attach(Category::factory()->count(6)->sequence(...array_map(fn (array $title) => ['title' => $title], $titles))->create(['context_id' => $this->journal->id]));

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSeeTextInOrder(['atoms', 'Écologie', 'Part 2', 'Part 10', 'Zoology', 'Without English']);
    }

    public function test_the_label_with_the_facts_needs_no_script(): void
    {
        $this->enable('publication-facts-label');
        $article = $this->article(['data_availability' => ['en' => '<p>On request.</p>']]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva'], 'competing_interests' => ['en' => '<p>Owns a salt mine.</p>']]);

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()
            ->assertSee('id="data-availability-statement"', false)
            ->assertSee('<polygon', false)->assertDontSee('components.icons')
            ->assertSee('<a href="#data-availability-statement">Yes</a>', false)
            ->assertSee('<a href="#competing-interests">Yes</a>', false)
            ->assertSeeTextInOrder(['Competing Interests', 'Owns a salt mine.', 'Publication Facts', 'Peer reviewers', 'Editorial team list', 'To learn about these publication facts, click']);
    }

    public function test_the_page_to_pay(): void
    {
        Mail::fake();
        $this->journal->update([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'payment_plugin_name' => ManualPayment::NAME,
            'manual_payment_instructions' => "Send a cheque.\nTo Moss Street.", 'contact_email' => 'contact@example.org', 'contact_name' => 'Contact',
        ]);
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $payment = app(RequestPayment::class)->handle($this->journal, $reader, PaymentType::PurchaseArticle, $this->article(['title' => ['en' => 'On <i>salt</i>']])->submission_id, new Price('12.5', 'EUR'));
        $url = "/physics/payment/pay/$payment->id";

        $this->visit($url, $reader)->assertOk()->assertSee('(On <i>salt</i>)', false)->assertSeeTextInOrder(['Title', 'Fee', '12.50 (EUR)', 'Send a cheque.', 'Send notification of payment'])->assertSee("Send a cheque.<br />\nTo Moss Street.", false);
        $this->followingRedirects()->post("$url/announcement")->assertSeeText(__('payment.announced'))->assertDontSeeText('Send notification of payment');
        app(FulfillPayment::class)->handle($payment->id, app(ManualPayment::class));
        $this->visit($url, $reader)->assertOk()->assertSeeTextInOrder([__('payment.paymentReceived'), '12.50 (EUR)', __('common.date')]);
    }

    public function test_the_home_page_shows_what_the_managers_have_chosen(): void
    {
        $this->journal->update(['current_issue_id' => $this->issue()->id]);
        Category::factory()->create(['context_id' => $this->journal->id, 'path' => 'physics-of-salt']);
        $this->article();
        $parts = ['1' => '<section class="current_issue">', '2' => '<div class="sections latest_articles">', '3' => '<li class="category_physics-of-salt">'];

        foreach ([[], ['1'], ['2'], ['3'], ['3', '2'], ['1', '2', '3']] as $chosen) {
            app(PluginManager::class)->settings('default', $this->journal)->update(['journal_content_organization' => $chosen]);
            $page = (string) $this->visit('/physics')->assertOk()->getContent();

            $this->assertEqualsCanonicalizing($chosen, array_map(strval(...), array_keys(array_filter($parts, fn (string $part) => str_contains($page, $part)))));
        }

        // An empty value in an old database.
        DB::table('plugin_settings')->where('setting_name', 'journalContentOrganization')->update(['setting_value' => '']);
        $this->app['cache']->flush();
        $this->visit('/physics')->assertOk()->assertDontSee($parts['1'], false);
    }

    public function test_the_latest_articles_are_those_outside_of_issues(): void
    {
        app(PluginManager::class)->settings('default', $this->journal)->update(['journal_content_organization' => ['2']]);
        $this->journal->update(['items_per_page' => 2]);
        $this->article(['title' => ['en' => 'In an issue'], 'issue_id' => $this->issue()->id]);
        $this->article(['title' => ['en' => 'Before its issue'], 'issue_id' => $this->issue(['published' => false])->id, 'date_published' => now()->subDays(3)]);
        $this->article(['title' => ['en' => 'By itself'], 'date_published' => now()->subDays(2)]);
        $this->article(['title' => ['en' => 'The newest'], 'date_published' => now()->subDay()]);

        $this->visit('/physics')->assertOk()->assertSeeTextInOrder(['The newest', 'By itself'])->assertDontSeeText('In an issue')->assertDontSeeText('Before its issue')
            ->assertSee('publishedPublicationsPage=2', false);
        $this->visit('/physics?publishedPublicationsPage=2')->assertOk()->assertSeeText('Before its issue')->assertDontSeeText('By itself');
        $this->visit('/physics?publishedPublicationsPage=9')->assertOk()->assertDontSeeText('By itself');
    }

    private function nextVersion(Publication $article): Publication
    {
        $next = $article->replicate(['publication_id']);
        $next->fill(['version_major' => 2, 'version_minor' => 0])->save();
        $article->submission->update(['current_publication_id' => $next->id]);

        return $next;
    }

    private function comments(Publication $version, string ...$texts): void
    {
        foreach ($texts as $text) {
            UserComment::factory()->approved()->create(['publication_id' => $version->id, 'user_id' => User::factory(), 'comment_text' => $text]);
        }
    }

    private function enable(string $plugin): void
    {
        app(PluginManager::class)->settings($plugin, $this->journal)->setEnabled(true);
    }
}
