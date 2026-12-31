<?php

namespace Tests\Feature\Site;

use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\NavigationDefaults;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Blocks\CustomBlock;
use Pkp\Core\Website\Blocks\CustomBlocks;
use Pkp\Core\Website\Themes;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** What is around the content of a page: header, menus, languages, the blocks at the bottom. */
final class FrameTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
        $this->journal = Journal::factory()->create([
            'path' => 'physics', 'name' => ['en' => 'Physics Today'], 'online_issn' => '2049-3630', 'supported_locales' => ['en', 'fr_CA', 'ar'],
            'privacy_statement' => [],
        ]);
        app(NavigationDefaults::class)->create($this->journal);
    }

    public function test_a_guest_sees_the_menus_and_can_sign_in(): void
    {
        $this->get('/physics')->assertOk()
            ->assertSeeInOrder(['<a class="skip-link"', '<header', '2049-3630', '<main id="skip-to-main"', '<footer'], false)
            ->assertSee('http://localhost/physics/en/about/contact')
            ->assertSee('http://localhost/physics/en/login')
            ->assertDontSee('/logout')
            ->assertDontSee('about/privacy')
            ->assertDontSee('##');
    }

    public function test_somebody_who_is_signed_in_sees_the_account(): void
    {
        $this->actingAs($this->reader('<b>ana</b>'))->get('/physics')->assertOk()
            ->assertSee('&lt;b&gt;ana&lt;/b&gt;', false)
            ->assertDontSee('<b>ana</b>', false)
            ->assertSee('<form method="post" action="http://localhost/physics/en/logout"', false)
            ->assertSee('http://localhost/physics/en/user/profile')
            ->assertDontSee('href="http://localhost/physics/en/login"', false);
    }

    public function test_whoever_has_a_dashboard_sees_how_many_notifications_are_new(): void
    {
        app(NavigationDefaults::class)->create(null);
        // Once in each of the menus: in the header, for small screens and in the footer. The line with the
        // name of the reader leads to the dashboard too, but has no number.
        $counts = fn (User $user, string $path) => substr_count((string) $this->actingAs($user)->get($path)->assertOk()->getContent(), 'class="task_count"');
        $people = array_map(fn (Role $role) => $this->userWithRole($role, $this->journal), ['editor' => Role::SectionEditor, 'reader' => Role::Reader]);
        $people['admin'] = $this->userWithRole(Role::SiteAdmin, null);

        foreach ($people as $user) {
            UserNotification::factory()->create(['user_id' => $user->id, 'type' => NotificationType::NewTask, 'date_read' => null]);
        }

        $this->assertSame([3, 0, 3], [$counts($people['editor'], '/physics'), $counts($people['reader'], '/physics'), $counts($people['admin'], '/physics')]);
        $this->assertSame([0, 3], [$counts($people['editor'], '/'), $counts($people['admin'], '/')]);
    }

    public function test_search_engines_leave_out_a_journal_that_is_not_public_yet(): void
    {
        $this->get('/physics')->assertOk()->assertDontSee('noindex');

        $this->journal->update(['enabled' => false]);
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal))->get('/physics')->assertOk()
            ->assertSee('<meta name="robots" content="noindex">', false);
    }

    public function test_the_links_to_the_page_that_is_open_are_marked(): void
    {
        $marked = '<a href="http://localhost/physics/en/about" aria-current="page"';

        $this->get('/physics/en/about?x=1')->assertOk()->assertSee($marked, false);
        $this->get('/physics')->assertOk()->assertDontSee('/about" aria-current', false);
    }

    public function test_the_text_at_the_bottom_is_that_of_the_journal_or_of_the_site(): void
    {
        $this->journal->update(['description' => ['en' => '<p>In short</p>']]);
        $this->get('/physics')->assertOk()
            ->assertSeeInOrder(['data-reveal', '<p>In short</p>', 'http://localhost/physics/en/about/aboutThisPublishingSystem'], false);

        $this->journal->update(['page_footer' => ['en' => '<p>Our address</p>']]);
        $this->get('/physics')->assertOk()->assertSee('<p>Our address</p>', false)->assertDontSee('data-reveal', false);

        Site::current()->update(['page_footer' => ['en' => '<p>The library</p>']]);
        Journal::factory()->create();
        $this->get('/')->assertOk()->assertSee('<p>The library</p>', false)->assertSee('http://localhost/index/about/aboutThisPublishingSystem');
    }

    public function test_the_page_is_there_in_other_languages_also_from_right_to_left(): void
    {
        $this->get('/physics/ar')->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('href="http://localhost/physics/fr_CA"', false)
            ->assertSee('lang="fr-CA"', false);
    }

    public function test_changing_the_language_leads_back_to_the_same_page(): void
    {
        $this->get('/physics/user/setLocale/fr_CA?source='.urlencode('/physics/en/about/contact?x=1'))->assertRedirect('/physics/about/contact?x=1');
        $this->get('/physics')->assertSee('<html lang="fr-CA"', false);

        $this->get('/physics/user/setLocale/ar?source='.urlencode('https://evil.example/physics'))->assertRedirect('http://localhost/physics/ar');
        $this->get('/physics/user/setLocale/ar?source='.urlencode('//evil.example'))->assertRedirect('http://localhost/physics/ar');
        $this->get('/physics/user/setLocale/de')->assertRedirect();
        $this->get('/index/user/setLocale/fr_CA')->assertRedirect();

        // Without its language this would be the address of another site.
        foreach (['/en//evil.example', '/en//evil.example/en/x', '/en/\\evil.example'] as $source) {
            $this->get('/index/user/setLocale/en?source='.urlencode($source))->assertRedirect('http://localhost');
        }
        $this->get('/physics/user/setLocale/ar?source[]=/physics')->assertRedirect('http://localhost/physics/ar');
    }

    public function test_only_a_form_signs_out(): void
    {
        $user = $this->reader('ana');

        $this->actingAs($user)->get('/physics/login/signOut')->assertOk()->assertSee(__('site.confirmSignOut'));
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/physics/logout')->assertRedirect();
        $this->assertGuest('web');
        $this->app->forgetScopedInstances();
        $this->get('/physics/login/signOut')->assertRedirect();
    }

    public function test_somebody_working_as_another_can_go_back(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $author = $this->userWithRole(Role::Author, $this->journal);
        $this->actingAs($manager)->get('/physics');
        app(Impersonation::class)->start($manager, $author);
        $this->app->forgetScopedInstances();

        $this->get('/physics')->assertOk()->assertSee('action="http://localhost/physics/en/login/signOutAsUser"', false);
        $this->post('/physics/login/signOutAsUser')->assertRedirect();
        $this->assertAuthenticatedAs($manager, 'web');
    }

    public function test_the_logo_is_named(): void
    {
        Storage::fake('public');
        $this->journal->update(['page_header_logo_image' => ['en' => ['uploadName' => 'logo.png', 'width' => 200, 'height' => 50, 'altText' => '']]]);
        Storage::disk('public')->put("journals/{$this->journal->id}/logo.png", UploadedFile::fake()->image('logo.png')->getContent());

        $this->get('/physics')->assertSee('alt="Physics Today"', false)->assertSee('logo.png');
    }

    public function test_the_managers_choose_and_order_the_blocks(): void
    {
        $optics = Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Optics'], 'path' => 'optics']);
        Category::factory()->create(['context_id' => $this->journal->id, 'parent_id' => $optics->id, 'title' => ['en' => 'Lasers'], 'path' => 'lasers']);
        $blocks = app(CustomBlocks::class);
        $blocks->save($this->journal, new CustomBlock('custom-hours', new Localized(['en' => 'Hours <i>']), new Localized(['en' => '<p style="color:red">9–5</p>']), showTitle: true));
        $this->journal->update(['reader_information' => ['en' => '<p>Read</p>'], 'sidebar' => [
            'languagetoggleblockplugin', 'gone', 'custom-hours', 'browseblockplugin', 'informationblockplugin', 'makesubmissionblockplugin', 'webfeedblockplugin', 'developedbyblockplugin', 'subscriptionblockplugin',
        ]]);

        $this->get('/physics')->assertOk()
            ->assertSeeInOrder(['footer-sidebar', 'Français', 'Hours &lt;i&gt;', '<p style="color:red">9–5</p>', 'Optics', 'Lasers', __('navigation.infoForReaders'), __('plugins.block.makeSubmission.linkLabel'), 'WebFeedGatewayPlugin/atom', __('common.software')], false)
            ->assertDontSee('gone')
            ->assertDontSee('about/subscriptions')
            ->assertDontSee('information/authors');

        $this->app->forgetScopedInstances();
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $this->get('/physics')->assertOk()->assertSee(__('plugins.block.subscription.loginToVerifySubscription'));
        $this->app->forgetScopedInstances();
        $this->actingAs($this->reader('ana'))->get('/physics')->assertOk()->assertSee('about/subscriptions');
    }

    public function test_a_message_after_a_form_is_shown_once(): void
    {
        $this->withSession(['status' => 'Saved <b>', '_flash' => ['new' => [], 'old' => ['status']]])->get('/physics')
            ->assertSee('<div class="messages-message" role="status">Saved &lt;b&gt;</div>', false);
        $this->get('/physics')->assertDontSee('Saved');
    }

    public function test_the_pages_of_a_list(): void
    {
        app(Themes::class)->apply();

        $show = fn (int $page, int $total) => Blade::render('<x-pagination :$paginator :url="$url" />', [
            'paginator' => new LengthAwarePaginator([], $total, 10, $page),
            'url' => fn (int $page) => $page === 1 ? '/archive' : "/archive/$page",
        ]);

        $this->assertSame('', trim($show(1, 10)));
        $first = $show(1, 25);
        $this->assertStringContainsString('href="/archive/2" rel="next"', $first);
        $this->assertStringNotContainsString('rel="prev"', $first);
        $this->assertStringContainsString('href="/archive" rel="prev"', $show(2, 25));
        $this->assertStringContainsString('pagination-skip', $show(10, 300));
        $this->assertSame(1, substr_count($show(10, 300), 'aria-current="page"'));
        $this->assertStringNotContainsString('href="/archive/10"', $show(10, 300));
    }

    private function reader(string $username): User
    {
        return tap($this->userWithRole(Role::Reader, $this->journal))->update(['username' => $username]);
    }
}
