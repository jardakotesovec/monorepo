<?php

namespace Tests\Feature\Accounts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SignInTest extends TestCase
{
    use ReadsAuditLog, RefreshDatabase;

    private Site $site;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics', 'supported_locales' => ['en']]);
    }

    public function test_the_pages_exist_for_the_site_and_for_a_journal(): void
    {
        foreach (['index', 'physics'] as $where) {
            $this->get("/$where/login")->assertOk()->assertSee('name="username"', false)->assertHeader('Content-Language', 'en');
            $this->get("/$where/login/lostPassword")->assertOk();
            $this->get("/$where/user/register")->assertOk();
        }

        $this->get('/nowhere/login')->assertNotFound();
    }

    public function test_signing_in_at_the_site_leads_to_the_work_in_the_journal_that_stands_for_it(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $signIn = function () use ($manager): TestResponse {
            $this->app->forgetScopedInstances();
            $response = $this->post('/index/login', ['username' => $manager->username, 'password' => 'secret-password']);
            $this->post('/index/logout');

            return $response;
        };

        $signIn()->assertRedirect(url('physics/dashboard/editorial'));
        Journal::factory()->create();
        $signIn()->assertRedirect(url('/'));
        $this->site->update(['redirect_context_id' => $this->journal->id]);
        $signIn()->assertRedirect(url('physics/dashboard/editorial'));
    }

    public function test_nonsense_in_the_address_breaks_no_page(): void
    {
        foreach (['login?source[]=x', 'login/resetPassword/abc?email[]=x', 'user/register?source[a]=x', 'login/resetPassword/abc'] as $page) {
            $this->get("/physics/$page")->assertOk();
        }

        foreach (['login', 'login/lostPassword', 'login/resetPassword', 'user/register'] as $page) {
            $this->post("/physics/$page", array_fill_keys(['username', 'password', 'email', 'token', 'source', 'remember', 'interests', 'userGroups', 'givenName'], ['x' => ['y']]))
                ->assertRedirect()->assertSessionHasErrors();
        }

        $this->post('/physics/login/resetPassword', ['email' => 'a@example.org', 'token' => ['x'], 'password' => 'a new password', 'password_confirmation' => 'a new password'])
            ->assertSessionHasErrors('token');
    }

    public function test_signing_in_leads_to_the_place_of_the_role(): void
    {
        $places = [
            [Role::Manager, 'physics/dashboard/editorial'],
            [Role::Reviewer, 'physics/dashboard/reviewAssignments'],
            [Role::Author, 'physics/dashboard/mySubmissions'],
            [Role::Reader, 'physics'],
        ];

        foreach ($places as [$role, $place]) {
            $user = $this->userWithRole($role, $this->journal);
            $this->signIn($user->username)->assertRedirect(url($place));
            $this->assertAuthenticatedAs($user, 'web');
            $this->assertNotNull($user->fresh()->date_last_login);
            $this->post('/physics/logout')->assertRedirect(url('physics/login'));
            $this->assertGuest('web');
        }
    }

    public function test_a_reader_who_came_from_a_dashboard_gets_the_journal(): void
    {
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $author = $this->userWithRole(Role::Author, $this->journal);

        foreach (['/physics/dashboard', '/physics/en/dashboard/editorial?x=1'] as $page) {
            foreach ([[$reader, 'physics'], [$author, $page]] as [$user, $place]) {
                $this->withSession(['url.intended' => url($page)])->signIn($user->username)->assertRedirect(url($place))->assertSessionMissing('url.intended');
                $this->post('/physics/logout');
                $this->signIn($user->username, ['source' => $page])->assertRedirect(url($place));
                $this->post('/physics/logout');
            }
        }

        $this->withSession(['url.intended' => url('/physics/user/profile')])->signIn($reader->username)->assertRedirect(url('physics/user/profile'));
    }

    public function test_after_signing_out_the_form_knows_once_who_it_was(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);

        foreach (['physics', 'index'] as $where) {
            $this->signIn($user->username);
            $this->post("/$where/logout")->assertRedirect(url("$where/login"));
            $this->get("/$where/login")->assertOk()->assertSee("value=\"$user->email\"", false);
            $this->get("/$where/login")->assertOk()->assertDontSee($user->email);
        }

        $this->get('/physics/login/signOut')->assertRedirect(url('physics/login'));
    }

    public function test_who_is_signed_in_does_not_get_the_forms(): void
    {
        Journal::factory()->create();
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($user->username);

        foreach (['login', 'login/lostPassword', 'login/resetPassword/abc?email=x'] as $page) {
            $this->get("/physics/$page")->assertRedirect(url('physics/dashboard/mySubmissions'));
            $this->get("/index/$page")->assertRedirect(url('/'));
        }
    }

    public function test_the_session_gets_a_new_id(): void
    {
        $user = User::factory()->create();
        $this->get('/physics/login');
        $before = session()->getId();
        $this->signIn($user->username);

        $this->assertNotSame($before, session()->getId());
    }

    /** @return iterable<array{string, bool}> */
    public static function sources(): iterable
    {
        yield 'a page' => ['/physics/reviewer/submission/3?reviewId=4', true];
        yield 'another site' => ['https://evil.example', false];
        yield 'without protocol' => ['//evil.example', false];
        yield 'backslash' => ['/\\evil.example', false];
        yield 'backslashes later' => ['/a\\..\\\\evil.example', false];
        yield 'line break' => ["/a\r\nSet-Cookie: x=y", false];
        yield 'tab, which browsers drop' => ["/\t/evil.example", false];
        yield 'script' => ['javascript:alert(1)', false];
        yield 'user name trick' => ['@evil.example', false];
    }

    #[DataProvider('sources')]
    public function test_only_pages_of_this_site_are_a_target(string $source, bool $isSafe): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);

        $this->signIn($user->username, ['source' => $source])->assertRedirect(url($isSafe ? $source : 'physics'));
    }

    public function test_unknown_account_wrong_password_and_blocked_attempts_get_the_same_answer(): void
    {
        $user = User::factory()->create();

        $unknown = $this->errorOf($this->signIn('nobody', ['password' => 'wrong']));
        $wrong = $this->errorOf($this->signIn($user->username, ['password' => 'wrong']));

        foreach (range(2, 5) as $ignored) {
            $this->signIn($user->username, ['password' => 'wrong']);
        }
        // The right password does not help any more.
        $blocked = $this->errorOf($this->signIn($user->username));

        $this->assertSame($unknown, $wrong);
        $this->assertSame($unknown, $blocked);
        $this->assertStringContainsString('wait 5 min', $blocked);
        $this->assertGuest('web');

        $this->travel(301)->seconds();
        $this->signIn($user->username);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_failed_attempts_from_one_address_do_not_lock_out_another(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $ignored) {
            $this->signIn($user->username, ['password' => 'wrong']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.7'])->signIn($user->username);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_a_site_that_has_switched_off_the_limit_keeps_it_off(): void
    {
        $user = User::factory()->create();
        $this->site->update(['rate_limit_enabled' => false]);
        $this->assertDatabaseHas('site_settings', ['setting_name' => 'rateLimitEnabled', 'setting_value' => '0']);

        foreach (range(1, 6) as $ignored) {
            $refused = $this->errorOf($this->signIn($user->username, ['password' => 'wrong']));
        }

        $this->assertSame(__('user.login.loginError'), $refused);
        $this->signIn($user->username);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_a_disabled_account_is_told_so_only_with_the_right_password(): void
    {
        $user = User::factory()->create(['disabled' => true, 'disabled_reason' => 'Spam']);

        $this->assertStringNotContainsString('Spam', $this->errorOf($this->signIn($user->username, ['password' => 'wrong'])));
        $this->assertStringContainsString('Spam', $this->errorOf($this->signIn($user->username)));
        $this->assertGuest('web');
    }

    public function test_a_temporary_password_has_to_be_replaced_first(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $user->update(['must_change_password' => true]);

        $this->get('/physics/login/changePassword')->assertRedirect(url('physics/login'));
        $this->signIn($user->username, ['source' => '/physics/about'])->assertRedirect(url('physics/login/changePassword'));
        $this->assertGuest('web');
        $this->get('/physics/login/changePassword')->assertOk();

        $this->post('/physics/login/changePassword', ['password' => 'secret-password', 'password_confirmation' => 'secret-password'])
            ->assertSessionHasErrors('password');
        $this->post('/physics/login/changePassword', ['password' => 'my own password', 'password_confirmation' => 'my own password'])
            ->assertRedirect(url('physics/about'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(password_verify('my own password', $user->fresh()->password));
    }

    public function test_the_step_for_a_temporary_password_expires(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);
        $this->signIn($user->username);
        $this->travel(16)->minutes();

        $this->post('/physics/login/changePassword', ['password' => 'my own password', 'password_confirmation' => 'my own password'])
            ->assertRedirect(url('physics/login'));
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_a_password_changed_elsewhere_ends_the_session(): void
    {
        $this->collectAuditLog();
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($user->username);
        $this->get('/physics/user/registered')->assertOk();

        $user->update(['password' => 'changed elsewhere']);
        $this->app['auth']->forgetGuards();

        $this->get('/physics/user/registered')->assertRedirect(url('physics/login'));
        $this->assertGuest('web');
        $this->assertAudited(AuditEvent::SessionEnded, ['reason' => 'password_changed']);
    }

    public function test_another_ip_address_ends_the_session_if_the_site_wants_it(): void
    {
        foreach ([[true, 302], [false, 200]] as [$setting, $status]) {
            config(['pkp.session_check_ip' => $setting]);
            $this->signIn($this->userWithRole(Role::Author, $this->journal)->username);
            $this->app['auth']->forgetGuards();

            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->get('/physics/user/registered')->assertStatus($status);
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
            $this->post('/physics/logout');
        }
    }

    public function test_an_operator_who_loses_their_account_does_not_go_on_as_another_user(): void
    {
        $operator = $this->userWithRole(Role::Manager, $this->journal);
        $user = $this->userWithRole(Role::Author, $this->journal);
        $changes = [
            fn () => $operator->update(['password' => 'changed elsewhere']),
            fn () => $operator->update(['disabled' => true]),
        ];

        foreach ($changes as $change) {
            $this->signIn($operator->username, ['password' => 'secret-password']);
            app(Impersonation::class)->start($operator, $user);
            $this->get('/physics/user/registered')->assertOk();

            // Not the password of the user they work as.
            $user->update(['password' => fake()->password(10)]);
            $this->app['auth']->forgetGuards();
            $this->get('/physics/user/registered')->assertOk();

            $change();
            $this->app['auth']->forgetGuards();
            $this->get('/physics/user/registered')->assertRedirect(url('physics/login'));
            $this->assertGuest('web');
            $operator->update(['password' => 'secret-password']);
        }
    }

    public function test_choosing_a_new_password_with_the_link(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $user = User::factory()->create(['date_validated' => null, 'must_change_password' => true]);
        $link = $this->requestLink($user);

        $this->get($link)->assertOk()->assertSee('name="token"', false);
        $form = $this->resetForm($link);
        $this->post('/physics/login/resetPassword', [...$form, 'email' => 'another@example.org'])->assertSessionHasErrors('email');
        $this->post('/physics/login/resetPassword', [...$form, 'password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post('/physics/login/resetPassword', $form)->assertRedirect(url('physics/login'))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(password_verify('a new password', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertNotNull($user->date_validated);

        // Only once.
        $this->assertLinkIsDead($link);
        $this->post('/physics/login/resetPassword', [...$form, 'password' => 'another one', 'password_confirmation' => 'another one']);
        $this->assertTrue(password_verify('a new password', $user->fresh()->password));
    }

    public function test_signing_in_makes_the_link_worthless(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $user = User::factory()->create();
        $link = $this->requestLink($user);
        $this->signIn($user->username);
        $this->post('/physics/logout');

        $this->assertLinkIsDead($link);
        $this->post('/physics/login/resetPassword', $this->resetForm($link))->assertSessionHasErrors('email');
    }

    public function test_the_link_expires(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $user = User::factory()->create();
        $link = $this->requestLink($user);
        $this->travel(121)->minutes();
        $this->assertLinkIsDead($link);

        $this->post('/physics/login/resetPassword', $this->resetForm($link))->assertSessionHasErrors('email');
    }

    public function test_a_journal_does_not_write_the_mail_with_the_link_to_accounts_that_are_not_its_own(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $own = $this->userWithRole(Role::Author, $this->journal);
        $shared = $this->userWithRole(Role::Author, $this->journal);
        $this->giveRole($shared, Role::Manager, Journal::factory()->create());
        $admin = $this->userWithRole(Role::SiteAdmin, null);

        $this->assertStringStartsWith(url('physics/login/resetPassword'), $this->requestLink($own));
        foreach ([$shared, $admin] as $user) {
            $this->assertStringStartsWith(url('index/login/resetPassword'), $this->requestLink($user));
        }
    }

    public function test_signing_in_with_the_password_confirms_it(): void
    {
        $user = $this->userWithRole(Role::SiteAdmin, null);
        $this->withHeader('Referer', 'http://localhost');
        $this->signIn($user->username);
        $this->getJson('/api/v2/site')->assertOk();
    }

    public function test_a_source_is_followed_as_it_is_in_a_subdirectory(): void
    {
        $server = ['SCRIPT_NAME' => '/ojs/index.php', 'SCRIPT_FILENAME' => '/var/www/ojs/index.php'];
        $user = $this->userWithRole(Role::Author, $this->journal);

        $this->withServerVariables($server)
            ->post('http://localhost/ojs/physics/login', ['username' => $user->username, 'password' => 'secret-password', 'source' => '/ojs/physics/submissions?x=1'])
            ->assertHeader('Location', '/ojs/physics/submissions?x=1');
        $this->withServerVariables($server)->get('http://localhost/ojs/physics/login?source=/ojs/physics/submissions')
            ->assertHeader('Location', '/ojs/physics/submissions');
    }

    public function test_asking_for_the_link_does_not_tell_who_has_an_account(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $answers = [];
        $known = User::factory()->create()->email;
        $disabled = User::factory()->create(['disabled' => true])->email;

        foreach ([$known, $disabled, 'nobody@example.org'] as $email) {
            $response = $this->from('/physics/login/lostPassword')->post('/physics/login/lostPassword', ['email' => $email])->assertSessionHasNoErrors();
            $answers[] = [$response->status(), $response->headers->get('Location'), session('password_link_sent')];
        }

        $this->assertCount(1, array_unique($answers, SORT_REGULAR));
        $this->get('/physics/login/lostPassword')->assertOk()->assertSee(__('user.login.lostPassword.confirmationSent'))->assertDontSee('name="email"', false);
        Event::assertDispatchedTimes(PasswordResetRequested::class, 1);
    }

    public function test_the_link_to_reset_is_not_stored_in_plain_text(): void
    {
        Event::fake([PasswordResetRequested::class]);
        $form = $this->resetForm($this->requestLink(User::factory()->create()));

        $this->assertNotSame($form['token'], DB::table('password_reset_tokens')->value('token'));
    }

    /** @param array<string, mixed> $input */
    private function signIn(string $username, array $input = []): TestResponse
    {
        return $this->post('/physics/login', ['username' => $username, 'password' => 'secret-password', ...$input]);
    }

    /** The page tells so at once, not only after a password was entered. */
    private function assertLinkIsDead(string $link): void
    {
        $this->get($link)->assertOk()
            ->assertDontSee('name="token"', false)
            ->assertSee(__('user.login.lostPassword.invalidHash'))
            ->assertSee(url('physics/login/lostPassword'));
    }

    private function errorOf(TestResponse $response): string
    {
        $response->assertSessionHasErrors('username');

        return session('errors')->first('username');
    }

    private function requestLink(User $user): string
    {
        $this->post('/physics/login/lostPassword', ['email' => strtoupper($user->email)])->assertRedirect();

        return Event::dispatched(PasswordResetRequested::class)->last()[0]->link();
    }

    /** @return array<string, string> */
    private function resetForm(string $link): array
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        return [
            'token' => basename((string) parse_url($link, PHP_URL_PATH)),
            'email' => $query['email'],
            'password' => 'a new password',
            'password_confirmation' => 'a new password',
        ];
    }

    /** Not every browser says where it comes from, and the address that is remembered instead of it has no language. */
    public function test_what_was_wrong_is_said_also_after_the_language_was_added_to_the_address(): void
    {
        $this->journal->update(['supported_locales' => ['en', 'fr_CA']]);

        $this->get('/physics/fr_CA/login')->assertOk();
        $this->followingRedirects()->post('/physics/fr_CA/login', ['username' => 'nobody', 'password' => 'wrong'])->assertOk()
            ->assertSee('system-form-error', false)->assertSee('value="nobody"', false);
    }

    public function test_the_form_for_a_new_password_has_the_key_of_the_link(): void
    {
        $token = Password::createToken(User::factory()->create(['email' => 'eva@example.org']));

        foreach (['physics', 'index'] as $where) {
            $this->get("/$where/login/resetPassword/$token?email=eva@example.org")->assertOk()
                ->assertSee("name=\"token\" value=\"$token\"", false)->assertSee('name="email" value="eva@example.org"', false);
        }
    }
}
