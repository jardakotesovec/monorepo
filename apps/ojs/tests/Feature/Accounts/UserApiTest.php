<?php

namespace Tests\Feature\Accounts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\AccountCreated;
use Pkp\Core\Events\MastheadVisibilityChanged;
use Pkp\Core\Events\RolesEnded;
use Pkp\Core\Mail\Accounts\RoleEnded;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class UserApiTest extends TestCase
{
    use AccountHelpers, ReadsAuditLog, RefreshDatabase;

    private const string USERS = '/api/v2/journals/physics/users';

    private Journal $journal;

    private Journal $other;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->other = Journal::factory()->create(['path' => 'chemistry']);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->manager->update(['given_name' => ['en' => 'Zoe'], 'family_name' => ['en' => 'Zimmer']]);
        Sanctum::actingAs($this->manager);
    }

    public function test_the_list_has_everybody_with_a_role_in_the_journal_now_or_before(): void
    {
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $former = $this->userWithRole(Role::Author, $this->journal);
        $former->memberships()->update(['date_end' => now()->subDay()]);
        $this->userWithRole(Role::Reader, $this->other);
        User::factory()->create();

        $this->assertSame([$this->manager->id, $reader->id, $former->id], $this->ids('sort=id'));
        $this->assertSame([$former->id, $reader->id, $this->manager->id], $this->ids('sort=-id'));
        $this->assertSame([$former->id], $this->ids('roleStatus=ended'));
        $this->assertSame([], $this->ids('roles[]=author&roleStatus=current'));
        $this->assertSame([$reader->id], $this->ids('roles[]=reader'));
        $this->assertSame([$reader->id], $this->ids('userGroupIds[]='.$reader->memberships()->value('user_group_id')));
        $this->getJson(self::USERS.'?roles[]=emperor&sort=password&perPage=1000')
            ->assertUnprocessable()->assertJsonStructure(['errors' => ['roles.0', 'sort', 'perPage']]);
    }

    public function test_all_filters_are_about_the_same_role(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $user->memberships()->update(['date_end' => now()->subDay()]);
        $this->giveRole($user, Role::Author, $this->journal);

        $this->assertSame([], $this->ids('roles[]=reader&roleStatus=current'));
        $this->assertSame([$user->id], $this->ids('roles[]=reader&roleStatus=ended'));
    }

    public function test_search(): void
    {
        $ana = $this->userWithRole(Role::Reviewer, $this->journal, ['name' => ['en' => 'External Reviewer']]);
        $ana->update(['given_name' => ['en' => 'Ána'], 'family_name' => ['en' => 'Silva'], 'affiliation' => ['en' => 'Universidade 100%'], 'interests' => ['quantum optics'], 'email' => 'ana@lisbon.example']);
        $this->giveRole($ana, Role::Author, $this->other, ['name' => ['en' => 'Secret Society']]);
        $eva = $this->userWithRole(Role::Reader, $this->journal);
        $eva->update(['given_name' => ['en' => 'Eva'], 'family_name' => ['en' => 'Silva']]);

        $this->assertSame([$ana->id, $eva->id], $this->ids('search=silva&sort=id'));
        foreach (['silva universidade', '100%25', 'OPTICS', 'lisbon', 'external', $ana->username] as $search) {
            $this->assertSame([$ana->id], $this->ids("search=$search"), $search);
        }
        foreach (['silva nobody', '1%25%25', 'society', 'x_x'] as $search) {
            $this->assertSame([], $this->ids("search=$search"), $search);
        }
    }

    public function test_finding_one_person(): void
    {
        $ana = $this->userWithRole(Role::Reader, $this->journal);
        $ana->update(['username' => 'ana', 'email' => 'Ana@example.org', 'orcid' => 'https://orcid.org/0000-0002-1825-0097']);
        $this->userWithRole(Role::Reader, $this->journal)->update(['username' => 'anabel', 'email' => 'x-ana@example.org']);
        $this->userWithRole(Role::Reader, $this->other)->update(['username' => 'eva']);

        foreach (['ana', 'ANA@example.org', '0000-0002-1825-0097', 'https://orcid.org/0000-0002-1825-0097'] as $identifier) {
            $this->assertSame([$ana->id], $this->ids('identifier='.urlencode($identifier)), $identifier);
        }
        foreach (['an', 'eva', '0000-0002-1825-009', '%25'] as $identifier) {
            $this->assertSame([], $this->ids("identifier=$identifier"), $identifier);
        }

        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->assertSame([], $this->ids('identifier=ana'));
        $this->assertSame([$ana->id], $this->ids('identifier=0000-0002-1825-0097'));
    }

    public function test_an_email_to_one_person(): void
    {
        Mail::fake();
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $url = self::USERS."/$user->id/message";

        $this->postJson($url, ['message' => ['subject' => 'Hello', 'body' => '<p>Dear {$recipientName}</p>']])->assertNoContent();
        Mail::assertQueued(MessageToUser::class, fn (MessageToUser $mail) => $mail->hasTo($user->email)
            && str_contains($mail->render(), 'Dear '.e($user->name())));

        $this->postJson($url, ['message' => ['subject' => '', 'body' => '<p></p>']])->assertUnprocessable()
            ->assertJsonValidationErrors(['message.subject', 'message.body']);
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->postJson($url, ['message' => ['subject' => 'Hello', 'body' => 'Text']])->assertForbidden();
        Mail::assertQueuedCount(1);
    }

    public function test_what_the_forms_offer(): void
    {
        User::factory()->create(['username' => 'asilva']);
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        $suggestion = fn (array $names) => $this->getJson(self::USERS.'/usernameSuggestion?'.http_build_query($names));
        $suggestion(['givenName' => 'Ána Maria', 'familyName' => 'da Silva'])->assertOk()->assertJsonPath('data.username', 'adasilva');
        $suggestion(['givenName' => 'Ána', 'familyName' => 'Silva'])->assertJsonPath('data.username', 'asilva1');
        $suggestion(['givenName' => 'Madonna'])->assertJsonPath('data.username', 'madonna');
        $suggestion([])->assertUnprocessable();

        $this->manager->update(['interests' => ['Quantum optics', 'Birds']]);
        Sanctum::actingAs($this->manager);
        $this->getJson('/api/v2/journals/physics/reviewingInterests?search=OPT')->assertOk()->assertExactJson(['data' => ['Quantum optics']]);
        $this->getJson('/api/v2/journals/physics/reviewingInterests')->assertJsonCount(2, 'data');

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $suggestion(['givenName' => 'Eva'])->assertForbidden();
    }

    public function test_sorting_by_name(): void
    {
        $names = [['Bea', 'Adams'], ['Ana', 'Adams'], ['Madonna', null], ['Carl', 'Zorn']];
        $ids = [];
        foreach ($names as [$given, $family]) {
            $user = $this->userWithRole(Role::Reader, $this->journal);
            $user->update(['given_name' => ['en' => $given], 'family_name' => $family ? ['en' => $family] : null]);
            $ids[$given] = $user->id;
        }
        $expected = [$ids['Ana'], $ids['Bea'], $ids['Madonna'], $this->manager->id, $ids['Carl']];

        $this->assertSame($expected, $this->ids('sort=name'));
        $this->assertSame(array_reverse($expected), $this->ids('sort=-name'));
        $this->assertSame(array_slice($expected, 2, 2), $this->ids('sort=name&perPage=2&page=2'));
    }

    public function test_the_list_does_not_query_per_user(): void
    {
        $add = function () {
            $user = $this->userWithRole(Role::Reviewer, $this->journal);
            $user->update(['interests' => ['optics']]);
            $this->giveRole($user, Role::Author, Journal::factory()->create());
        };
        $add();
        $few = $this->countQueries(fn () => $this->getJson(self::USERS.'?search=e')->assertOk());
        array_map($add, range(1, 5));

        $this->assertSame($few, $this->countQueries(fn () => $this->getJson(self::USERS.'?search=e')->assertOk()));
        $this->assertLessThanOrEqual(16, $few);
    }

    public function test_an_answer_has_no_secrets_and_no_roles_elsewhere(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $user->update(['api_key' => 'topsecretkey', 'orcid_access_token' => 'topsecrettoken', 'remember_token' => 'topsecretcookie']);
        $elsewhere = $this->giveRole($user, Role::Author, $this->other);

        $body = $this->getJson(self::USERS."/$user->id")->assertOk()->assertJsonCount(1, 'data.roles')
            ->assertJsonPath('data.can.update', false)->assertJsonPath('data.can.manageRoles', true)->getContent();

        $this->assertStringNotContainsString('topsecret', $body);
        $this->assertStringNotContainsString($user->fresh()->password, $body);
        $this->assertStringNotContainsString((string) $elsewhere->name, $body);
    }

    public function test_the_name_somebody_prefers_counts_in_its_own_language(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $user->update(['given_name' => ['en' => 'Pat'], 'family_name' => ['en' => 'Profile'], 'preferred_public_name' => ['en' => 'Dr. Pat P.'], 'biography' => ['en' => '<p>Studies turbulence.</p>']]);
        $this->journal->update(['supported_locales' => ['en', 'fr_CA']]);

        $this->getJson(self::USERS."/$user->id")->assertJsonPath('data.name', 'Dr. Pat P.');
        $this->getJson(self::USERS."/$user->id", ['Accept-Language' => 'fr-CA'])->assertJsonPath('data.name', 'Pat Profile');
        $this->assertSame([$user->id], $this->ids('search=turbulence'));
    }

    public function test_section_editors_see_who_somebody_is_but_not_their_address(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));

        $data = $this->getJson(self::USERS."/$user->id")->assertOk()->json('data');
        $this->assertArrayHasKey('givenName', $data);
        foreach (['email', 'username', 'phone', 'lastLoginAt'] as $private) {
            $this->assertArrayNotHasKey($private, $data);
        }
        $this->assertSame([], $this->ids('search='.$user->email));
        $this->assertSame([], $this->ids('search='.$user->username));
        $this->postJson(self::USERS, [])->assertForbidden();
        $this->patchJson(self::USERS."/$user->id", [])->assertForbidden();
    }

    public function test_who_may_not_look_at_users(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);

        foreach ([Role::Assistant, Role::Reviewer, Role::Author, Role::Reader, Role::SubscriptionManager] as $role) {
            Sanctum::actingAs($this->userWithRole($role, $this->journal));
            $this->getJson(self::USERS)->assertForbidden();
            $this->getJson(self::USERS."/$user->id")->assertForbidden();
        }

        // A manager of another journal.
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->other));
        $this->getJson(self::USERS)->assertForbidden();
    }

    public function test_people_of_other_journals_are_not_there(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->other);
        $role = $user->memberships()->value('user_user_group_id');

        $this->getJson(self::USERS."/$user->id")->assertNotFound();
        $this->patchJson(self::USERS."/$user->id", ['country' => 'PT'])->assertNotFound();
        $this->postJson(self::USERS."/$user->id/disable")->assertNotFound();
        $this->postJson(self::USERS."/$user->id/merge", ['intoUserId' => $this->manager->id])->assertNotFound();
        $this->postJson(self::USERS."/$user->id/impersonate")->assertNotFound();
        $this->deleteJson(self::USERS."/$user->id/roles/$role")->assertNotFound();

        // Somebody of both journals: the roles in the other one are not there.
        $this->giveRole($user, Role::Reader, $this->journal);
        $this->deleteJson(self::USERS."/$user->id/roles/$role")->assertNotFound();
        $this->patchJson(self::USERS."/$user->id/roles/$role", ['isOnMasthead' => true])->assertNotFound();
        // The role of somebody else.
        $this->deleteJson(self::USERS."/$user->id/roles/".$this->manager->memberships()->value('user_user_group_id'))->assertNotFound();
    }

    public function test_creating_an_account(): void
    {
        Event::fake([AccountCreated::class]);
        $this->collectAuditLog();
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        $group = $this->group(Role::Author);
        $new = ['username' => 'ana', 'email' => 'ana@example.org', 'givenName' => ['en' => 'Ana'], 'userGroupIds' => [$group->id]];

        $id = $this->postJson(self::USERS, $new)->assertCreated()->assertJsonPath('data.roles.0.userGroupId', $group->id)->json('data.id');
        $user = User::findOrFail($id);
        $this->assertNull($user->date_validated);
        Event::assertDispatched(fn (AccountCreated $event) => $event->user->is($user));
        $this->assertAudited(AuditEvent::UserCreated, ['targetUserId' => $id]);

        $this->postJson(self::USERS, $new)->assertUnprocessable()->assertJsonStructure(['errors' => ['username', 'email']]);
        $this->postJson(self::USERS, [...$new, 'username' => 'eva', 'email' => 'eva@example.org', 'password' => 'given password', 'mustChangePassword' => true])->assertCreated();
        $eva = User::findByEmail('eva@example.org');
        $this->assertTrue($eva->must_change_password);
        $this->assertTrue(password_verify('given password', $eva->password));
        Event::assertDispatchedTimes(AccountCreated::class, 1);
    }

    public function test_only_site_administrators_add_accounts_and_change_them(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $new = ['username' => 'ana', 'email' => 'ana@example.org', 'givenName' => ['en' => 'Ana'], 'userGroupIds' => [$this->group(Role::Author)->id]];

        $this->getJson(self::USERS)->assertOk()->assertJsonPath('meta.can.create', false)->assertJsonPath('meta.total', 2);
        $this->getJson(self::USERS."/$user->id")->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.changeStatus', true)->assertJsonPath('data.can.merge', true)->assertJsonPath('data.can.manageRoles', true);
        $this->postJson(self::USERS, $new)->assertForbidden();
        $this->patchJson(self::USERS."/$user->id", ['country' => 'PT'])->assertForbidden();
        $this->assertNull(User::findByEmail('ana@example.org'));

        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        $this->getJson(self::USERS)->assertOk()->assertJsonPath('meta.can.create', true);
        $this->getJson(self::USERS."/$user->id")->assertJsonPath('data.can.update', true);
        $this->patchJson(self::USERS."/$user->id", ['country' => 'PT'])->assertOk();
        $this->postJson(self::USERS, $new)->assertCreated();
    }

    public function test_an_account_gets_only_roles_of_the_journal(): void
    {
        $new = ['username' => 'ana', 'email' => 'ana@example.org', 'givenName' => ['en' => 'Ana']];
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));

        foreach ([$this->group(Role::Manager, $this->other), UserGroup::factory()->create(['role_id' => Role::SiteAdmin, 'context_id' => null])] as $group) {
            $this->postJson(self::USERS, [...$new, 'userGroupIds' => [$group->id]])->assertUnprocessable();
            $this->postJson(self::USERS.'/'.$this->manager->id.'/roles', ['userGroupId' => $group->id])->assertUnprocessable();
        }

        $this->postJson(self::USERS, [...$new, 'userGroupIds' => []])->assertUnprocessable();
        $this->assertNull(User::findByEmail('ana@example.org'));
    }

    public function test_changing_an_account(): void
    {
        $this->collectAuditLog();
        $user = $this->userWithRole(Role::Author, $this->journal);
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));

        $this->patchJson(self::USERS."/$user->id", ['country' => 'PT', 'givenName' => ['fr_CA' => 'Anne']])->assertOk()->assertJsonPath('data.country', 'PT');
        $this->assertSame((string) $user->given_name->in('en'), $user->fresh()->given_name->in('en'));

        $this->patchJson(self::USERS."/$user->id", ['email' => 'new@example.org', 'password' => 'given password', 'mustChangePassword' => true])->assertOk();
        $user->refresh();
        $this->assertSame('new@example.org', $user->email);
        $this->assertNull($user->date_validated);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue(password_verify('given password', $user->password));
        $this->assertAudited(AuditEvent::UserPasswordChanged, ['targetUserId' => $user->id]);

        foreach (['username' => 'x', 'isDisabled' => true, 'orcid' => 'x', 'editorialNotes' => 'x', 'userGroupIds' => [], 'dateValidated' => 'x', 'apiKey' => 'x'] as $property => $value) {
            $this->patchJson(self::USERS."/$user->id", [$property => $value])->assertUnprocessable();
        }
    }

    public function test_the_roles_are_part_of_an_account(): void
    {
        Event::fake([RolesEnded::class, MastheadVisibilityChanged::class]);
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $elsewhere = $this->giveRole($user, Role::Author, $this->other);
        [$author, $editor, $reviewer] = array_map(fn (Role $role) => $this->group($role, attributes: ['masthead' => true])->id, [Role::Author, Role::SectionEditor, Role::Reviewer]);
        $save = fn (array $roles) => $this->patchJson(self::USERS."/$user->id", $roles);
        $listed = fn () => $user->memberships()->notEnded()->whereRelation('userGroup', 'context_id', $this->journal->id)->orderBy('user_group_id')
            ->pluck('masthead', 'user_group_id')->map(fn ($listed) => (bool) $listed)->all();

        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        $save(['userGroupIds' => [$author, $editor, $reviewer], 'mastheadUserGroupIds' => [$editor]])->assertOk();
        $this->assertSame([$author => false, $editor => true, $reviewer => true], $listed());

        $save(['userGroupIds' => [$author, $editor]])->assertOk();
        $this->assertSame([$author => false, $editor => true], $listed());
        $save(['userGroupIds' => [$author, $editor], 'mastheadUserGroupIds' => [$author]])->assertOk();
        $this->assertSame([$author => true, $editor => false], $listed());
        $save(['country' => 'PT'])->assertOk();
        $this->assertCount(2, $listed());

        // One "Reader", one "Reviewer", and nobody gets an email about them.
        $this->assertSame(2, $user->memberships()->whereNotNull('date_end')->count());
        Event::assertNotDispatched(RolesEnded::class, fn (RolesEnded $event) => $event->notify);
        Event::assertNotDispatched(MastheadVisibilityChanged::class);
        $this->assertSame(1, $user->memberships()->notEnded()->whereRelation('userGroup', 'context_id', $this->other->id)->count());

        $save(['userGroupIds' => []])->assertJsonValidationErrors('userGroupIds');
        $save(['userGroupIds' => [$this->group(Role::Author, $this->other)->id]])->assertJsonValidationErrors('userGroupIds.0');
        $save(['userGroupIds' => [$author], 'mastheadUserGroupIds' => [$editor]])->assertJsonValidationErrors('mastheadUserGroupIds.0');

        $id = $this->postJson(self::USERS, ['username' => 'ana', 'email' => 'ana@example.org', 'givenName' => ['en' => 'Ana'],
            'userGroupIds' => [$author, $editor], 'mastheadUserGroupIds' => [$author]])->assertCreated()->json('data.id');
        $this->assertEquals([$author => true, $editor => false], User::findOrFail($id)->memberships()->pluck('masthead', 'user_group_id')->all());
    }

    public function test_the_list_to_choose_from_for_a_merge(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $free = User::factory()->create();
        $theirs = $this->userWithRole(Role::Author, $this->other);

        $this->assertSame([$this->manager->id], $this->ids("sort=id&exceptId=$user->id"));
        $this->assertSame([$this->manager->id, $free->id], $this->ids("sort=id&exceptId=$user->id&includeWithoutRole=1"));
        $this->assertSame([$user->id], $this->ids('roles[]=reader&includeWithoutRole=1'));
        $this->postJson(self::USERS."/$user->id/merge", ['intoUserId' => $theirs->id])->assertJsonValidationErrors('intoUserId');
        $this->postJson(self::USERS."/$user->id/merge", ['intoUserId' => $free->id])->assertOk()->assertJsonPath('data.id', $free->id);

        $admin = $this->userWithRole(Role::SiteAdmin, null);
        Sanctum::actingAs($admin);
        $this->assertSame([$this->manager->id, $free->id, $theirs->id, $admin->id], $this->ids('sort=id&includeWithoutRole=1'));

        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->assertNotContains($theirs->id, $this->ids('includeWithoutRole=1'));
    }

    public function test_accounts_that_a_manager_may_not_touch(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        $this->giveRole($admin, Role::Reader, $this->journal);
        $shared = $this->userWithRole(Role::Reader, $this->journal);
        $this->giveRole($shared, Role::Reader, $this->other);
        $soon = $this->userWithRole(Role::Reader, $this->journal);
        $this->giveRole($soon, Role::Reader, $this->other);
        $soon->memberships()->latest('user_user_group_id')->first()->update(['date_start' => now()->addWeek()]);
        $target = $this->userWithRole(Role::Reader, $this->journal);

        foreach ([$admin, $shared, $soon, $this->manager] as $user) {
            $this->patchJson(self::USERS."/$user->id", ['password' => 'taken over by me'])->assertForbidden();
            $this->postJson(self::USERS."/$user->id/disable")->assertForbidden();
            $this->postJson(self::USERS."/$user->id/enable")->assertForbidden();
            $this->postJson(self::USERS."/$user->id/merge", ['intoUserId' => $target->id])->assertForbidden();
            $this->assertTrue(password_verify('secret-password', $user->fresh()->password));
        }

        foreach ([$admin, $shared, $soon] as $user) {
            $this->postJson(self::USERS."/$target->id/merge", ['intoUserId' => $user->id])->assertForbidden();
        }

        // Who has left the other journal is not its user any more.
        $shared->memberships()->whereRelation('userGroup', 'context_id', $this->other->id)->update(['date_end' => now()->subDay()]);
        $this->postJson(self::USERS."/$shared->id/enable")->assertOk();

        // Another site administrator cannot either.
        $colleague = $this->userWithRole(Role::SiteAdmin, null);
        Sanctum::actingAs($colleague);
        $this->patchJson(self::USERS."/$admin->id", ['password' => 'taken over by me'])->assertForbidden();
        $this->patchJson(self::USERS."/$soon->id", ['country' => 'PT'])->assertOk();
    }

    public function test_a_manager_without_the_settings_permit_does_not_manage_users(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]));

        $this->patchJson(self::USERS."/$user->id", ['country' => 'PT'])->assertForbidden();
        $this->postJson(self::USERS."/$user->id/roles", ['userGroupId' => $this->group(Role::Manager)->id])->assertForbidden();
        $this->postJson(self::USERS, [])->assertForbidden();
    }

    public function test_disabling_and_enabling(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $user->createToken('script');
        $user->forceFill(['remember_token' => 'abc'])->save();
        config(['session.driver' => 'database']);
        foreach ([$user->id, null] as $id) {
            DB::table('sessions')->insert(['id' => "session-$id", 'user_id' => $id, 'payload' => '', 'last_activity' => time()]);
        }
        $activation = Invitation::factory()->create(['context_id' => $this->journal->id, 'type' => InvitationType::Registration, 'user_id' => $user->id, 'email' => null]);

        $this->postJson(self::USERS."/$user->id/disable", ['reason' => 'Spam'])->assertOk()->assertJsonPath('data.disabledReason', 'Spam');
        $this->assertSame(InvitationStatus::Cancelled, $activation->fresh()->status);
        $this->assertSame([$user->id], $this->ids('isDisabled=true'));
        $this->postJson(self::USERS."/$user->id/roles", ['userGroupId' => $this->group(Role::Author)->id])->assertConflict();

        $this->postJson(self::USERS."/$user->id/enable")->assertOk()->assertJsonPath('data.isDisabled', false)->assertJsonPath('data.disabledReason', null);
        $this->assertFalse($user->fresh()->disabled);
        // Nothing from before works again.
        $this->assertNull($user->fresh()->remember_token);
        $this->assertSame(['session-'], DB::table('sessions')->pluck('id')->all());
    }

    public function test_a_disabled_user_is_out_at_once(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $this->signOut();
        $this->post('/physics/login', ['username' => $user->username, 'password' => 'secret-password']);
        $token = $user->createToken('script')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->get('/physics/user/registered')->assertOk();

        $user->update(['disabled' => true]);
        $this->app['auth']->forgetGuards();
        $this->get('/physics/user/registered')->assertRedirect(url('physics/login'));
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v2/journals/physics/me', ['Authorization' => "Bearer $token"])->assertUnauthorized();
    }

    public function test_giving_and_ending_roles(): void
    {
        Event::fake([RolesEnded::class, MastheadVisibilityChanged::class]);
        $this->collectAuditLog();
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $url = self::USERS."/$user->id/roles";
        $group = $this->group(Role::SectionEditor, attributes: ['masthead' => true]);

        $id = $this->postJson($url, ['userGroupId' => $group->id])->assertCreated()
            ->assertJsonPath('data.isActive', true)->assertJsonPath('data.isOnMasthead', true)->json('data.id');
        $this->postJson($url, ['userGroupId' => $group->id])->assertConflict();
        $this->patchJson("$url/$id", ['isOnMasthead' => false])->assertOk()->assertJsonPath('data.isOnMasthead', false);
        $this->patchJson("$url/$id", ['isOnMasthead' => false])->assertOk();
        Event::assertDispatchedTimes(MastheadVisibilityChanged::class, 1);
        $this->assertAudited(AuditEvent::RoleAssigned, ['targetUserId' => $user->id, 'userGroupId' => $group->id]);

        $this->deleteJson("$url/$id")->assertNoContent();
        $this->deleteJson("$url/$id")->assertConflict();
        Event::assertDispatched(fn (RolesEnded $event) => $event->notify && $event->user->is($user));
        $roles = $this->getJson(self::USERS."/$user->id")->assertJsonCount(2, 'data.roles')->json('data.roles');
        $ended = array_find($roles, fn (array $role) => $role['userGroupId'] === $group->id);
        $this->assertSame([true, today()->toDateString()], [$ended['hasEnded'], $ended['endDate']]);

        // One for later is taken back without a trace.
        $later = $this->postJson($url, ['userGroupId' => $group->id, 'startDate' => now()->addMonth()->toDateString()])
            ->assertCreated()->assertJsonPath('data.isActive', false)->assertJsonPath('data.hasEnded', false)
            ->assertJsonPath('data.startDate', now()->addMonth()->toDateString())->json('data.id');
        $this->postJson($url, ['userGroupId' => $group->id])->assertConflict();
        $this->deleteJson("$url/$later")->assertNoContent();
        $this->assertSame(2, $user->memberships()->count());
        $this->postJson($url, ['userGroupId' => $group->id, 'startDate' => '2030-02-01', 'endDate' => '2030-01-01'])->assertUnprocessable();
    }

    public function test_removing_somebody_from_the_journal(): void
    {
        Mail::fake();
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $author = $this->giveRole($user, Role::Author, $this->journal);
        $later = $this->group(Role::Reviewer);
        $user->memberships()->create(['user_group_id' => $later->id, 'date_start' => now()->addMonth()]);
        $this->giveRole($user, Role::Author, $this->other);

        $this->deleteJson(self::USERS."/$user->id/roles")->assertNoContent();
        $this->deleteJson(self::USERS."/$user->id/roles")->assertNoContent();

        // One email names all of them.
        Mail::assertQueuedCount(1);
        Mail::assertQueued(RoleEnded::class, fn (RoleEnded $mail) => $mail->hasTo($user->email)
            && str_contains($mail->render(), e("$author->name, $later->name")));

        $this->assertSame([$this->other->id], $user->memberships()->active()->with('userGroup')->get()->pluck('userGroup.context_id')->all());
    }

    public function test_nobody_shuts_themselves_out(): void
    {
        $url = self::USERS.'/'.$this->manager->id.'/roles';
        $role = $this->manager->memberships()->sole();

        $this->deleteJson("$url/$role->id")->assertConflict();
        $this->deleteJson($url)->assertConflict();
        $this->assertTrue($role->fresh()->isActive());

        $this->giveRole($this->manager, Role::Manager, $this->journal);
        $this->deleteJson("$url/$role->id")->assertNoContent();
    }

    public function test_the_roles_of_a_site_administrator_are_not_the_business_of_a_manager(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        $this->giveRole($admin, Role::Manager, $this->journal);

        $this->deleteJson(self::USERS."/$admin->id/roles")->assertForbidden();
        $this->postJson(self::USERS."/$admin->id/roles", ['userGroupId' => $this->group(Role::Reader)->id])->assertForbidden();
    }

    public function test_editorial_notes_are_for_editors_only(): void
    {
        $reviewer = $this->userWithRole(Role::Reviewer, $this->journal);
        $url = self::USERS."/$reviewer->id";

        $this->putJson("$url/editorialNotes", ['editorialNotes' => '<p>Slow</p><script>x</script>'])->assertOk()->assertJsonPath('data.editorialNotes', '<p>Slow</p>');
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->getJson($url)->assertJsonPath('data.editorialNotes', '<p>Slow</p>');

        // A reviewer who is an editor as well does not see their own.
        $this->giveRole($reviewer, Role::Manager, $this->journal);
        Sanctum::actingAs($reviewer->fresh());
        $this->assertArrayNotHasKey('editorialNotes', $this->getJson($url)->assertOk()->json('data'));
        $this->putJson("$url/editorialNotes", ['editorialNotes' => 'Great'])->assertForbidden();

        // Somebody who is no reviewer has none.
        $this->putJson(self::USERS.'/'.$this->userWithRole(Role::Reader, $this->journal)->id.'/editorialNotes', ['editorialNotes' => 'x'])->assertForbidden();
    }

    /** @return list<int> */
    private function ids(string $query): array
    {
        return $this->getJson(self::USERS."?$query")->assertOk()->json('data.*.id');
    }

    /** @param array<string, mixed> $attributes */
    private function group(Role $role, ?Journal $journal = null, array $attributes = []): UserGroup
    {
        return UserGroup::factory()->create([...$attributes, 'role_id' => $role, 'context_id' => ($journal ?? $this->journal)->id]);
    }
}
