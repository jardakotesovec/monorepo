<?php

namespace Tests\Feature\Accounts;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class OwnAccountTest extends TestCase
{
    use AccountHelpers, ReadsAuditLog, RefreshDatabase;

    private const string ME = '/api/v2/journals/physics/me';

    private Site $site;

    private Journal $journal;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->user = $this->userWithRole(Role::Reader, $this->journal);
        // As the browser sends it, so that there is a session.
        $this->withHeader('Referer', 'http://localhost');
        $this->actingAs($this->user, 'web');
    }

    public function test_the_profile(): void
    {
        $this->patchJson(self::ME.'/profile', [
            'givenName' => ['en' => 'Ana', 'fr_CA' => 'Anne'],
            'biography' => ['en' => '<p>Hello</p><script>alert(1)</script>'],
            'country' => 'PT', 'url' => 'https://example.org', 'locales' => ['fr_CA'], 'interests' => ['optics'],
        ])->assertOk()
            ->assertJsonPath('data.givenName.fr_CA', 'Anne')
            ->assertJsonPath('data.biography.en', '<p>Hello</p>')
            ->assertJsonPath('data.interests', ['optics'])
            ->assertJsonPath('data.pendingEmail', null);
        $this->patchJson(self::ME.'/profile', ['preferredAvatarInitials' => 'xyz'])->assertUnprocessable();
        $this->patchJson(self::ME.'/profile', ['preferredAvatarInitials' => 'zq'])->assertJsonPath('data.preferredAvatarInitials', 'zq');
        $this->getJson(self::ME)->assertJsonPath('data.initials', 'ZQ');

        $body = $this->getJson(self::ME.'/profile')->assertOk()->assertJsonPath('data.country', 'PT')->getContent();
        $this->assertStringNotContainsStringIgnoringCase('password', $body);
        $this->assertStringNotContainsStringIgnoringCase('apiKey', $body);
        $this->assertStringNotContainsStringIgnoringCase('gossip', $body);
        $this->assertStringNotContainsStringIgnoringCase('editorialNotes', $body);
    }

    public function test_when_the_first_role_begins(): void
    {
        $this->getJson(self::ME.'/profile')->assertOk()->assertJsonPath('data.firstRoleDate', null);

        $begin = now()->addWeek()->startOfDay();
        $this->user->memberships()->update(['date_start' => $begin]);
        $this->getJson(self::ME.'/profile')->assertOk()->assertJsonPath('data.firstRoleDate', $begin->toDateString());
    }

    public function test_the_page_of_the_profile(): void
    {
        Journal::factory()->create(['path' => 'chemistry', 'seq' => -1]);
        $this->get('/index/user/profile')->assertRedirect(url('physics/user/profile'));
        $this->get('/physics/user/profile')->assertOk();
    }

    public function test_the_page_of_the_profile_without_a_role(): void
    {
        Journal::factory()->create(['path' => 'chemistry', 'seq' => -1]);
        $this->actingAs(User::factory()->create()->fresh(), 'web');

        $this->get('/index/user/profile')->assertRedirect(url('chemistry/user/profile'));
    }

    public function test_the_profile_is_validated(): void
    {
        $this->patchJson(self::ME.'/profile', [
            'givenName' => ['en' => ''], 'country' => 'XX', 'url' => 'javascript:alert(1)', 'locales' => ['de'],
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['givenName.en', 'country', 'url', 'locales.0']]);
        $this->patchJson(self::ME.'/profile', ['familyName' => ['fr_CA' => 'Silva']])
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['givenName.fr_CA']]);
    }

    public function test_the_profile_changes_nothing_else(): void
    {
        foreach ([
            'email' => 'other@example.org', 'username' => 'other', 'password' => 'other password', 'disabled' => false,
            'dateValidated' => '2020-01-01', 'date_validated' => '2020-01-01', 'gossip' => 'x', 'editorialNotes' => 'x', 'apiKey' => 'x', 'orcid' => 'x',
            'isOrcidVerified' => true, 'profileImage' => 'x', 'userId' => 1, 'roles' => 'x',
        ] as $property => $value) {
            $this->patchJson(self::ME.'/profile', [$property => $value])->assertUnprocessable()->assertJsonStructure(['errors' => [$property]]);
        }
    }

    public function test_the_picture(): void
    {
        Storage::fake('public');
        $upload = app(Uploads::class)->add(UploadedFile::fake()->image('me.png', 600, 300), $this->user);
        $url = $this->putJson(self::ME.'/profile/image', ['uploadId' => $upload->id])->assertOk()->json('data.profileImageUrl');
        $file = 'site/'.basename($url);

        Storage::disk('public')->assertExists($file);
        $this->assertSame([150, 75], array_slice(getimagesizefromstring(Storage::disk('public')->get($file)), 0, 2));

        $text = app(Uploads::class)->add(UploadedFile::fake()->createWithContent('me.png', '<svg onload="alert(1)">'), $this->user);
        $this->putJson(self::ME.'/profile/image', ['uploadId' => $text->id])->assertUnprocessable();
        // The one from before is still there.
        Storage::disk('public')->assertExists($file);
        $another = app(Uploads::class)->add(UploadedFile::fake()->image('x.png'), User::factory()->create());
        $this->putJson(self::ME.'/profile/image', ['uploadId' => $another->id])->assertUnprocessable();

        $this->deleteJson(self::ME.'/profile/image')->assertNoContent();
        Storage::disk('public')->assertMissing($file);
        $this->getJson(self::ME.'/profile')->assertJsonPath('data.profileImageUrl', null);
    }

    public function test_changing_the_password(): void
    {
        $this->user->forceFill(['remember_token' => 'before'])->save();
        $this->signOut();
        $this->post('/physics/login', ['username' => $this->user->username, 'password' => 'secret-password']);
        $this->collectAuditLog();
        $new = ['currentPassword' => 'secret-password', 'password' => 'my new password'];

        $this->putJson(self::ME.'/password', [...$new, 'currentPassword' => 'wrong'])->assertUnprocessable()->assertJsonStructure(['errors' => ['currentPassword']]);
        $this->putJson(self::ME.'/password', [...$new, 'password' => 'short'])->assertUnprocessable()
            ->assertJsonPath('errors.password.0', __('user.register.form.passwordLengthRestriction', ['length' => 6]));
        $this->putJson(self::ME.'/password', [...$new, 'password' => 'secret-password'])->assertUnprocessable();
        $this->withSession(['_token' => 'known to the page'])->putJson(self::ME.'/password', $new)->assertNoContent()->assertSessionHas('_token', 'known to the page');

        $this->assertTrue(password_verify('my new password', $this->user->fresh()->password));
        $this->assertNotSame('before', $this->user->fresh()->remember_token);
        $this->assertAudited(AuditEvent::PasswordChanged, ['userId' => $this->user->id]);

        // This session goes on.
        $this->app['auth']->forgetGuards();
        $this->getJson(self::ME.'/profile')->assertOk();
    }

    public function test_a_new_password_does_not_end_keep_me_logged_in(): void
    {
        $this->withHeader('Referer', 'http://localhost');
        $recaller = Auth::guard('web')->getRecallerName();
        $signIn = $this->post('/physics/login', ['username' => $this->user->username, 'password' => 'secret-password', 'remember' => 1]);
        $before = $signIn->getCookie($recaller)->getValue();

        $answer = $this->withCredentials()->withCookie($recaller, $before)
            ->putJson(self::ME.'/password', ['currentPassword' => 'secret-password', 'password' => 'my new password'])->assertNoContent();

        // Later, after the session has ended, only the new cookie signs in. Another browser has the old one.
        foreach ([[$before, 401], [$answer->getCookie($recaller)->getValue(), 200]] as [$cookie, $status]) {
            $this->flushSession();
            $this->app['auth']->forgetGuards();
            $this->withCookie($recaller, $cookie)->getJson(self::ME)->assertStatus($status);
        }
    }

    public function test_the_present_password_cannot_be_guessed(): void
    {
        $this->site->update(['rate_limit_max_attempts' => 3]);

        foreach (range(1, 3) as $ignored) {
            $this->putJson(self::ME.'/password', ['currentPassword' => 'guess', 'password' => 'my new password']);
        }

        $this->putJson(self::ME.'/password', ['currentPassword' => 'secret-password', 'password' => 'my new password'])->assertUnprocessable();
    }

    public function test_changing_the_email_address(): void
    {
        Event::fake([InvitationSent::class]);
        $old = $this->user->email;
        $change = ['email' => 'new@example.org', 'currentPassword' => 'secret-password'];

        $this->postJson(self::ME.'/email', [...$change, 'currentPassword' => 'wrong'])->assertUnprocessable();
        $this->postJson(self::ME.'/email', [...$change, 'email' => strtoupper(User::factory()->create()->email)])->assertUnprocessable();
        $this->postJson(self::ME.'/email', $change)->assertAccepted()->assertJsonPath('data.pendingEmail', 'new@example.org');
        $this->assertSame($old, $this->user->fresh()->email);
        $this->getJson(self::ME.'/profile')->assertJsonPath('data.pendingEmail', 'new@example.org')->assertJsonPath('data.email', $old);

        $sent = Event::dispatched(InvitationSent::class)->sole()[0];
        $this->assertSame('new@example.org', $sent->invitation->address());

        // Somebody else who gets hold of the link cannot use it.
        $this->signOut();
        $this->get($sent->link->accept())->assertRedirect();
        $this->actingAs(User::factory()->create(), 'web')->get($sent->link->accept())->assertOk()->assertSee('logout', false);
        $this->submit($sent->link->accept());
        $this->assertSame($old, $this->user->fresh()->email);

        $this->signOut();
        $this->actingAs($this->user->fresh(), 'web');
        $this->get($sent->link->accept())->assertOk()->assertSee('new@example.org');
        $this->submit($sent->link->accept())->assertOk();
        $this->assertSame('new@example.org', $this->user->fresh()->email);
    }

    public function test_an_address_that_was_taken_meanwhile_is_refused(): void
    {
        Event::fake([InvitationSent::class]);
        $this->postJson(self::ME.'/email', ['email' => 'new@example.org', 'currentPassword' => 'secret-password'])->assertAccepted();
        User::factory()->create(['email' => 'New@example.org']);
        $link = Event::dispatched(InvitationSent::class)->sole()[0]->link->accept();
        $old = $this->user->email;

        $this->submit($link)->assertOk();

        $this->assertSame($old, $this->user->fresh()->email);
        $this->assertSame(InvitationStatus::Pending, Invitation::query()->sole()->status);
    }

    public function test_the_change_of_address_can_be_called_off(): void
    {
        Event::fake([InvitationSent::class]);
        $this->postJson(self::ME.'/email', ['email' => 'new@example.org', 'currentPassword' => 'secret-password']);
        $this->deleteJson(self::ME.'/email')->assertNoContent();
        $this->getJson(self::ME.'/profile')->assertJsonPath('data.pendingEmail', null);

        $link = Event::dispatched(InvitationSent::class)->sole()[0]->link->accept();
        $this->submit($link);
        $this->assertNotSame('new@example.org', $this->user->fresh()->email);
    }

    public function test_tokens(): void
    {
        $this->postJson('/api/v2/passwordConfirmation', ['currentPassword' => 'secret-password'])->assertNoContent();
        $plain = $this->postJson(self::ME.'/tokens', ['name' => 'Script'])->assertCreated()->json('data.token');
        $list = $this->getJson(self::ME.'/tokens')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.hasLegacyKey', false);
        $this->assertStringNotContainsString(explode('|', $plain)[1], $list->getContent());
        $this->assertArrayNotHasKey('token', $list->json('data.0'));

        $this->signOut();
        $this->withHeaders(['Referer' => '', 'Authorization' => "Bearer $plain"]);
        $this->getJson(self::ME.'/profile')->assertOk()->assertJsonPath('data.id', $this->user->id);
        // A stolen token must not be a way to keep the account.
        $this->getJson(self::ME.'/tokens')->assertForbidden();
        $this->postJson(self::ME.'/tokens', ['name' => 'Another'])->assertForbidden();
        $this->putJson(self::ME.'/password', ['currentPassword' => 'secret-password', 'password' => 'my new password'])->assertForbidden();
        $this->postJson(self::ME.'/email', ['email' => 'x@example.org', 'currentPassword' => 'secret-password'])->assertForbidden();
    }

    public function test_a_session_alone_makes_no_token(): void
    {
        $this->collectAuditLog();
        $this->postJson(self::ME.'/tokens', ['name' => 'Script'])->assertStatus(423);

        $this->postJson('/api/v2/passwordConfirmation', ['currentPassword' => 'wrong'])->assertJsonValidationErrors('currentPassword');
        $this->assertAudited(AuditEvent::PasswordConfirmationFailed);
        $this->postJson(self::ME.'/tokens', ['name' => 'Script'])->assertStatus(423);

        $this->postJson('/api/v2/passwordConfirmation', ['currentPassword' => 'secret-password'])->assertNoContent();
        $this->assertAudited(AuditEvent::PasswordConfirmed);
        $this->postJson(self::ME.'/tokens', ['name' => 'Script'])->assertCreated();

        $this->travel(config('auth.password_timeout') + 1)->seconds();
        $this->postJson(self::ME.'/tokens', ['name' => 'Script'])->assertStatus(423);
    }

    public function test_the_password_can_be_guessed_only_a_few_times(): void
    {
        foreach (range(1, 10) as $ignored) {
            $this->postJson('/api/v2/passwordConfirmation', ['currentPassword' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/v2/passwordConfirmation', ['currentPassword' => 'secret-password'])->assertTooManyRequests();
    }

    public function test_only_own_tokens_can_be_deleted(): void
    {
        $other = User::factory()->create()->createToken('theirs')->accessToken;
        $own = $this->user->createToken('mine')->accessToken;

        $this->deleteJson(self::ME."/tokens/$other->id")->assertNotFound();
        $this->deleteJson(self::ME."/tokens/$own->id")->assertNoContent();
        $this->assertModelExists($other);
        $this->assertModelMissing($own);
    }

    public function test_the_key_of_the_first_api_can_be_revoked(): void
    {
        $this->user->update(['api_key' => 'abc', 'api_key_enabled' => true]);
        $this->getJson(self::ME.'/tokens')->assertJsonPath('meta.hasLegacyKey', true);
        $this->deleteJson(self::ME.'/tokens/legacy')->assertNoContent();
        $this->getJson(self::ME.'/tokens')->assertJsonPath('meta.hasLegacyKey', false);
    }

    public function test_an_impersonator_does_not_get_lasting_access(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->actingAs($manager, 'web');
        app(Impersonation::class)->start($manager, $this->user);

        $this->getJson(self::ME.'/tokens')->assertForbidden();
        $this->postJson(self::ME.'/tokens', ['name' => 'x'])->assertForbidden();
        $this->putJson(self::ME.'/password', ['currentPassword' => 'secret-password', 'password' => 'my new password'])->assertForbidden();
        $this->postJson(self::ME.'/email', ['email' => 'x@example.org', 'currentPassword' => 'secret-password'])->assertForbidden();
    }

    public function test_roles_to_take_and_give_back(): void
    {
        $reviewer = $this->group(Role::Reviewer);
        $this->getJson(self::ME.'/roles')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.hasRole', false);
        $this->postJson(self::ME.'/roles', ['userGroupId' => $reviewer->id])->assertCreated()->assertJsonPath('data.0.hasRole', true);
        $this->postJson(self::ME.'/roles', ['userGroupId' => $reviewer->id])->assertConflict();
        $this->deleteJson(self::ME."/roles/$reviewer->id")->assertNoContent();
        $this->getJson(self::ME.'/roles')->assertJsonPath('data.0.hasRole', false)->assertJsonPath('data.0.isInUse', false);
    }

    public function test_a_role_with_work_in_it_is_marked(): void
    {
        $author = $this->group(Role::Author);
        $reviewer = $this->group(Role::Reviewer);
        $marked = fn () => array_column(array_filter($this->getJson(self::ME.'/roles')->assertOk()->json('data'), fn (array $role) => $role['isInUse']), 'userGroupId');

        $submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        StageAssignment::factory()->create(['submission_id' => $submission->id, 'user_group_id' => $author->id, 'user_id' => $this->user->id]);
        $this->assertSame([$author->id], $marked());

        $submission->update(['status' => SubmissionStatus::Declined]);
        $review = ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'reviewer_id' => $this->user->id]);
        $this->assertSame([$reviewer->id], $marked());

        $review->update(['date_completed' => now()]);
        $this->assertSame([], $marked());
    }

    public function test_other_journals_to_join(): void
    {
        $open = Journal::factory()->create(['path' => 'open']);
        $reader = $this->group(Role::Reader, ['context_id' => $open->id]);
        $this->group(Role::Author, ['context_id' => $open->id, 'permit_self_registration' => false]);
        $this->group(Role::Reader, ['context_id' => Journal::factory()->create(['disable_user_reg' => true])->id]);
        $this->group(Role::Reader, ['context_id' => Journal::factory()->create(['enabled' => false])->id]);
        Journal::factory()->create();
        $this->group(Role::Author);

        $this->getJson(self::ME.'/roles/elsewhere')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.path', 'open')->assertJsonCount(1, 'data.0.roles')
            ->assertJsonPath('data.0.roles.0.userGroupId', $reader->id)->assertJsonPath('data.0.roles.0.hasRole', false);
        $this->postJson('/api/v2/journals/open/me/roles', ['userGroupId' => $reader->id])->assertCreated();
        $this->getJson(self::ME.'/roles/elsewhere')->assertJsonPath('data.0.roles.0.hasRole', true);
    }

    public function test_nobody_takes_a_role_that_is_not_open(): void
    {
        $other = Journal::factory()->create();
        $refused = [
            // Even if a wrong setting says that they are open.
            $this->group(Role::Manager), $this->group(Role::SectionEditor), $this->group(Role::Assistant), $this->group(Role::SubscriptionManager),
            $this->group(Role::Author, ['permit_self_registration' => false]),
            $this->group(Role::Reviewer, ['context_id' => $other->id]),
            $this->group(Role::SiteAdmin, ['context_id' => null]),
        ];

        foreach ($refused as $group) {
            $this->postJson(self::ME.'/roles', ['userGroupId' => $group->id])->assertUnprocessable();
        }

        $this->journal->update(['disable_user_reg' => true]);
        $this->postJson(self::ME.'/roles', ['userGroupId' => $this->group(Role::Author)->id])->assertUnprocessable();
        $this->assertSame(1, $this->user->memberships()->count());
    }

    public function test_a_role_given_by_the_journal_is_not_given_back_here(): void
    {
        $group = $this->giveRole($this->user, Role::Manager, $this->journal);

        $this->deleteJson(self::ME."/roles/$group->id")->assertForbidden();
        $this->deleteJson(self::ME.'/roles/'.$this->group(Role::Reader, ['context_id' => Journal::factory()->create()->id])->id)->assertNotFound();
    }

    public function test_a_visitor_has_no_account_here(): void
    {
        $this->signOut();

        foreach (['profile', 'tokens', 'roles'] as $page) {
            $this->getJson(self::ME."/$page")->assertUnauthorized();
        }
    }

    public function test_the_list_of_roles_needs_few_queries(): void
    {
        Sanctum::actingAs($this->user);
        $this->group(Role::Author);
        $few = $this->countQueries(fn () => $this->getJson(self::ME.'/roles')->assertOk());
        array_map(fn () => $this->group(Role::Reviewer), range(1, 5));

        $this->assertSame($few, $this->countQueries(fn () => $this->getJson(self::ME.'/roles')->assertOk()));
    }

    /** @param array<string, mixed> $attributes */
    private function group(Role $role, array $attributes = []): UserGroup
    {
        return UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => $role, 'permit_self_registration' => true, ...$attributes]);
    }
}
