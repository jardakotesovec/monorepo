<?php

namespace Tests\Feature\Accounts;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Captcha\Altcha;
use Pkp\Core\Captcha\Captchas;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use AccountHelpers, RefreshDatabase;

    private Site $site;

    private Journal $journal;

    private UserGroup $reader;

    private UserGroup $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->site = $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics', 'supported_locales' => ['en']]);
        $this->reader = $this->group(Role::Reader);
        $this->reviewer = $this->group(Role::Reviewer);
    }

    public function test_registering_in_a_journal_makes_a_reader_and_signs_in(): void
    {
        $this->register()->assertRedirect(url('physics/user/registered'));

        $user = User::findByEmail('ana@example.org');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame('Ana Silva', $user->name());
        $this->assertSame([$this->reader->id], $user->memberships()->active()->pluck('user_group_id')->all());
        $this->assertTrue(password_verify('a good password', $user->password));
        $this->assertNull($user->date_validated);
    }

    public function test_somebody_who_wants_to_review(): void
    {
        $this->register(['userGroups' => [$this->reviewer->id], 'interests' => 'optics, , quantum gravity ']);

        $user = User::findByEmail('ana@example.org');
        $this->assertSame([$this->reviewer->id], $user->memberships()->pluck('user_group_id')->all());
        $this->assertSame(['optics', 'quantum gravity'], $user->interests);
    }

    public function test_nobody_can_give_themselves_other_roles(): void
    {
        $manager = $this->group(Role::Manager);
        $closed = $this->group(Role::Reviewer, open: false);
        $elsewhere = $this->group(Role::Reviewer, Journal::factory()->create());

        foreach ([$manager, $closed, $elsewhere] as $group) {
            $this->register(['userGroups' => [$group->id]])->assertSessionHasErrors('userGroups.0');
        }

        // Fields that are not in the form.
        $this->register(['disabled' => 0, 'date_validated' => '2020-01-01', 'user_id' => 1, 'gossip' => 'x', 'must_change_password' => 0]);
        $user = User::findByEmail('ana@example.org');
        $this->assertNull($user->date_validated);
        $this->assertNull($user->gossip);
    }

    public function test_validation(): void
    {
        User::factory()->create(['username' => 'taken', 'email' => 'Taken@example.org']);

        $this->register([
            'username' => 'taken', 'email' => 'taken@EXAMPLE.org', 'givenName' => '', 'country' => 'XX',
            'password' => 'one password', 'password_confirmation' => 'another',
        ])->assertSessionHasErrors(['username', 'email', 'givenName', 'country', 'password']);
        $this->register(['username' => 'Ana Silva'])->assertSessionHasErrors('username');
        $this->register(['username' => 'TAKEN'])->assertSessionHasErrors(['username' => __('user.register.form.usernameExists')]);
        $this->register(['password' => 'short', 'password_confirmation' => 'other'])
            ->assertSessionHasErrors(['password' => __('user.register.form.passwordsDoNotMatch')]);
        $this->register(['password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors(['password' => __('user.register.form.passwordLengthRestriction', ['length' => Site::current()->min_password_length])]);
        $this->assertGuest('web');
    }

    public function test_passwords_of_a_file_are_refused_without_asking_a_service(): void
    {
        Http::preventStrayRequests();
        Site::current()->update(['password_uncompromised_enabled' => true]);
        $file = tempnam(sys_get_temp_dir(), 'passwords');
        file_put_contents($file, "# Common ones\nSunshine 2024\n");
        config(['pkp.refused_passwords' => $file]);

        $this->register(['password' => 'sunshine 2024', 'password_confirmation' => 'sunshine 2024'])->assertSessionHasErrors('password');
        $this->register(['password' => 'a rare one 2024', 'password_confirmation' => 'a rare one 2024'])->assertSessionHasNoErrors();
        unlink($file);
    }

    public function test_a_password_may_be_long(): void
    {
        $password = str_repeat('correct horse ', 5);
        $this->register(['password' => $password, 'password_confirmation' => $password])->assertSessionHasNoErrors();
    }

    public function test_the_page_that_a_visitor_wanted_is_kept(): void
    {
        $this->get('/physics/dashboard/mySubmissions?x=1')->assertRedirect(url('physics/login'));
        $this->get('/physics/login')->assertOk()->assertSee(e(url('physics/user/register').'?source='.urlencode('/physics/dashboard/mySubmissions?x=1')), false);
    }

    public function test_a_journal_that_is_not_enabled_leads_to_the_login(): void
    {
        $this->journal->update(['enabled' => false]);
        $this->get('/physics/user/register')->assertRedirect(url('physics/login'));
    }

    public function test_consents(): void
    {
        $this->register(['emailConsent' => 1]);
        $this->assertSame(0, User::findByEmail('ana@example.org')->notificationOptOuts()->count());
        $this->post('/physics/logout');

        $this->journal->update(['privacy_statement' => ['en' => 'We keep everything.']]);
        $other = ['username' => 'eva', 'email' => 'eva@example.org'];
        $this->register($other)->assertSessionHasErrors('privacyConsent');
        $this->register([...$other, 'privacyConsent' => 1])->assertSessionHasNoErrors();

        $optOuts = User::findByEmail('eva@example.org')->notificationOptOuts()->get();
        $this->assertCount(3, $optOuts);
        $this->assertSame([NotificationChannel::Email], $optOuts->pluck('setting_name')->unique()->values()->all());
    }

    public function test_registering_on_the_site_for_several_journals(): void
    {
        $chemistry = Journal::factory()->create(['privacy_statement' => ['en' => 'Private.']]);
        $chemists = $this->group(Role::Reviewer, $chemistry);
        $this->site->update(['privacy_statement' => ['en' => 'The site.']]);
        $groups = ['userGroups' => [$this->reader->id, $chemists->id]];

        $this->get('/index/user/register')->assertOk()->assertSee((string) $chemistry->name);
        $this->register($groups, 'index')->assertSessionHasErrors(["journalPrivacyConsent.$chemistry->id", 'sitePrivacyConsent'])->assertSessionDoesntHaveErrors('userGroups');
        $this->register([...$groups, 'sitePrivacyConsent' => 1, 'journalPrivacyConsent' => [$chemistry->id => 1]], 'index')
            ->assertSessionHasNoErrors()->assertRedirect(url('index/user/registered'));

        $user = User::findByEmail('ana@example.org');
        $this->assertEqualsCanonicalizing([$this->reader->id, $chemists->id], $user->memberships()->pluck('user_group_id')->all());
        $this->assertEqualsCanonicalizing([$this->journal->id, $chemistry->id], $user->notificationOptOuts()->distinct()->pluck('context_id')->all());
    }

    public function test_the_site_offers_its_journals_in_their_order(): void
    {
        $chemistry = Journal::factory()->create(['name' => ['en' => 'Chemistry Letters'], 'seq' => 1]);
        $this->group(Role::Reviewer, $chemistry);
        $this->journal->update(['seq' => 2]);
        $this->get('/index/user/register')->assertOk()->assertSeeInOrder(['Chemistry Letters', (string) $this->journal->name]);

        $chemistry->update(['seq' => 3]);
        $this->get('/index/user/register')->assertOk()->assertSeeInOrder([(string) $this->journal->name, 'Chemistry Letters']);
    }

    public function test_a_journal_can_be_closed_to_new_users(): void
    {
        $this->journal->update(['disable_user_reg' => true]);

        $this->get('/physics/user/register')->assertOk()->assertDontSee('<form', false)->assertSee(url('physics/login'));
        $this->register()->assertForbidden();
        // The site is closed when the last journal is.
        $this->register([], 'index')->assertForbidden();

        Journal::factory()->create();
        $this->register(['userGroups' => [$this->reader->id]], 'index')->assertSessionHasErrors('userGroups.0');
    }

    public function test_what_to_do_next(): void
    {
        $this->register();
        // Also for somebody who only comes back, even if the journal was closed since.
        $this->journal->update(['disable_user_reg' => true]);
        $this->get('/physics/user/register')->assertRedirect(url('physics/user/registered'));
        $this->get('/physics/user/registered')->assertOk()
            ->assertSee(url('physics/user/profile'))
            ->assertSee('"'.url('physics/submission').'"', false)
            ->assertSee(__('site.manageNotifications'))
            ->assertSee(__('navigation.backTo', ['page' => '<a href="'.url('physics').'">'.e($this->journal->name).'</a>']), false)
            ->assertDontSee(__('user.login.registrationComplete.manageSubmissions'));

        $this->giveRole(User::findByEmail('ana@example.org'), Role::Reviewer, $this->journal);
        $this->get('/physics/user/registered')->assertOk()->assertSee(url('physics/dashboard/reviewAssignments'));
        $this->get('/index/user/registered')->assertOk()->assertSee(url('index/user/profile'))->assertDontSee('dashboard');
    }

    public function test_the_errors_lead_to_their_fields(): void
    {
        $this->followingRedirects()->from('/physics/user/register')
            ->register(['affiliation' => '', 'username' => ''])
            ->assertSee(__('form.errorsOccurred'))
            ->assertSee('href="#affiliation"', false)
            ->assertSee('href="#username"', false);
    }

    public function test_an_account_can_have_to_be_confirmed(): void
    {
        config(['pkp.validate_email' => true]);
        Event::fake([InvitationSent::class]);

        $this->register()->assertOk()->assertSee('ana@example.org');
        $this->assertGuest('web');
        $user = User::findByEmail('ana@example.org');
        $this->assertTrue($user->disabled);
        $this->post('/physics/login', ['username' => 'ana', 'password' => 'a good password'])->assertSessionHasErrors('username');

        $link = Event::dispatched(InvitationSent::class)->sole()[0]->link->accept();
        $this->get($link)->assertOk();
        $this->assertTrue($user->fresh()->disabled, 'Looking at the page changes nothing.');
        $this->submit($link)->assertOk();

        $this->assertFalse($user->fresh()->disabled);
        $this->assertNotNull($user->fresh()->date_validated);
        $this->post('/physics/login', ['username' => 'ana', 'password' => 'a good password'])->assertSessionHasNoErrors();
    }

    public function test_the_link_to_confirm_does_not_bring_back_an_account_that_was_disabled_later(): void
    {
        config(['pkp.validate_email' => true]);
        Event::fake([InvitationSent::class]);
        $this->register();
        $link = Event::dispatched(InvitationSent::class)->sole()[0]->link->accept();
        $this->submit($link)->assertOk();
        $user = User::findByEmail('ana@example.org');
        $user->update(['disabled' => true]);

        $this->submit($link);

        $this->assertTrue($user->fresh()->disabled);
        $this->assertSame(1, Invitation::query()->where('type', InvitationType::Registration)->count());
    }

    public function test_the_form_is_kept_from_programs_by_altcha(): void
    {
        config(['pkp.captcha.driver' => 'altcha', 'pkp.captcha.altcha' => ['key' => 'secret', 'difficulty' => 50]]);
        $this->get('/physics/user/register')->assertOk()->assertSee('<altcha-widget', false);
        $this->register()->assertSessionHasErrors(['altcha' => __('common.captcha.error.missing-input-response')]);
        $this->register(['altcha' => 'nonsense'])->assertSessionHasErrors('altcha');

        $captcha = app(Captchas::class)->for(Captchas::REGISTER);
        $this->assertInstanceOf(Altcha::class, $captcha);
        $solution = $this->solve($captcha->challenge());

        $this->register(['altcha' => base64_encode(json_encode([...$solution, 'salt' => 'x?expires=99999999999']))])->assertSessionHasErrors('altcha');
        $this->register(['altcha' => base64_encode(json_encode($solution))])->assertSessionHasNoErrors();
        $this->post('/physics/logout');

        $this->register(['username' => 'eva', 'email' => 'eva@example.org', 'altcha' => base64_encode(json_encode($solution))])
            ->assertSessionHasErrors('altcha');
        $late = $this->solve($captcha->challenge());
        $this->travel(2)->hours();
        $this->register(['username' => 'eva', 'email' => 'eva@example.org', 'altcha' => base64_encode(json_encode($late))])
            ->assertSessionHasErrors('altcha');
    }

    public function test_the_form_is_kept_from_programs_by_recaptcha(): void
    {
        config(['pkp.captcha.driver' => 'recaptcha', 'pkp.captcha.recaptcha' => ['site_key' => 'site', 'secret_key' => 'secret', 'check_host' => true]]);
        Http::fake(['www.recaptcha.net/*' => Http::sequence()
            ->push(['success' => false])
            ->push(['success' => true, 'hostname' => 'evil.example'])
            ->pushStatus(500)
            ->push(['success' => true, 'hostname' => 'localhost'])]);

        $this->get('/physics/user/register')->assertOk()->assertSee('data-sitekey="site"', false)->assertDontSee('secret"', false);
        $this->register()->assertSessionHasErrors('g-recaptcha-response');

        foreach (range(1, 3) as $ignored) {
            $this->register(['g-recaptcha-response' => 'token'])->assertSessionHasErrors('g-recaptcha-response');
        }

        $this->register(['g-recaptcha-response' => 'token'])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request) => $request['secret'] === 'secret' && $request['response'] === 'token');
    }

    /** @param array<string, mixed> $input */
    private function register(array $input = [], string $where = 'physics'): TestResponse
    {
        return $this->post("/$where/user/register", [
            'givenName' => 'Ana',
            'familyName' => 'Silva',
            'affiliation' => 'University of Porto',
            'country' => 'PT',
            'email' => 'ana@example.org',
            'username' => 'ana',
            'password' => 'a good password',
            'password_confirmation' => 'a good password',
            ...$input,
        ]);
    }

    /**
     * @param  array<string, mixed>  $challenge
     * @return array<string, mixed>
     */
    private function solve(array $challenge): array
    {
        for ($number = 0; hash('sha256', $challenge['salt'].$number) !== $challenge['challenge']; $number++);

        return [...$challenge, 'number' => $number];
    }

    private function group(Role $role, ?Journal $journal = null, bool $open = true): UserGroup
    {
        return UserGroup::factory()->create(['role_id' => $role, 'context_id' => ($journal ?? $this->journal)->id, 'permit_self_registration' => $open]);
    }
}
