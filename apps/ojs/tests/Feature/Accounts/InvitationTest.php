<?php

namespace Tests\Feature\Accounts;

use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Invitations\InviteReviewer;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class InvitationTest extends TestCase
{
    use AccountHelpers, RefreshDatabase;

    private const string INVITATIONS = '/api/v2/journals/physics/invitations';

    private const array ACCOUNT = [
        'username' => 'ana', 'password' => 'a good password', 'password_confirmation' => 'a good password',
        'givenName' => 'Ana', 'familyName' => 'Silva', 'country' => 'PT',
    ];

    private Journal $journal;

    private User $manager;

    private UserGroup $editors;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([InvitationSent::class]);
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics', 'supported_locales' => ['en']]);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->editors = $this->group(Role::SectionEditor);
    }

    // The journal

    public function test_inviting_somebody_without_an_account(): void
    {
        Sanctum::actingAs($this->manager);
        $body = $this->invite(['email' => 'ana@example.org', 'givenName' => ['en' => 'Ana'], 'message' => ['subject' => 'Hi', 'body' => '<p>Join us</p>']])
            ->assertCreated()
            ->assertJsonPath('data.email', 'ana@example.org')
            ->assertJsonPath('data.name', 'Ana')
            ->assertJsonPath('data.givenName', ['en' => 'Ana'])
            ->assertJsonPath('data.roles.0.userGroupId', $this->editors->id)
            ->getContent();

        $sent = Event::dispatched(InvitationSent::class)->sole()[0];
        parse_str((string) parse_url($sent->link->accept(), PHP_URL_QUERY), $query);
        $this->assertSame('Hi', $sent->message['subject']);
        // The key is in the mail and nowhere else.
        $this->assertGreaterThanOrEqual(40, strlen($query['key']));
        $this->assertStringNotContainsString($query['key'], $body);
        $this->assertStringNotContainsString($sent->invitation->key_hash, $body);
        $this->assertStringNotContainsString($query['key'], json_encode(Invitation::query()->toBase()->get()));

        $id = $sent->invitation->id;
        $this->getJson(self::INVITATIONS)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id)->assertJsonPath('meta.total', 1);
        $this->getJson(self::INVITATIONS."/$id")->assertOk()->assertJsonPath('data.can.cancel', true);
        $this->postJson(self::INVITATIONS."/$id/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->postJson(self::INVITATIONS."/$id/cancel")->assertConflict();
        $this->getJson(self::INVITATIONS)->assertJsonCount(0, 'data');
    }

    public function test_an_invitation_is_validated(): void
    {
        Sanctum::actingAs($this->manager);
        $elsewhere = Journal::factory()->create();
        $member = $this->userWithRole(Role::Reader, $this->journal);
        $refused = [
            [],
            ['email' => 'no address'],
            ['email' => 'a@example.org', 'userId' => $member->id],
            // Somebody who has nothing to do with the journal is not looked up by number.
            ['userId' => User::factory()->create()->id],
            ['userId' => 999999],
            ['email' => User::factory()->create(['disabled' => true])->email],
            ['email' => 'a@example.org', 'userGroups' => []],
            ['email' => 'a@example.org', 'userGroups' => [['userGroupId' => $this->group(Role::Author, $elsewhere)->id]]],
            ['email' => 'a@example.org', 'userGroups' => [['userGroupId' => UserGroup::factory()->create(['role_id' => Role::SiteAdmin, 'context_id' => null])->id]]],
            ['email' => 'a@example.org', 'userGroups' => [['userGroupId' => $this->editors->id], ['userGroupId' => $this->editors->id]]],
            ['email' => 'a@example.org', 'username' => 'chosen', 'password' => 'by the manager'],
            ['userId' => $member->id, 'userGroups' => [['userGroupId' => $member->memberships()->value('user_group_id')]]],
        ];

        foreach ($refused as $input) {
            $this->invite($input)->assertUnprocessable();
        }

        $this->assertSame(0, Invitation::query()->count());
    }

    public function test_a_stranger_with_an_account_stays_a_stranger(): void
    {
        Sanctum::actingAs($this->manager);
        $user = User::factory()->create(['given_name' => ['en' => 'Hidden']]);

        $body = $this->invite(['email' => $user->email])->assertCreated()
            ->assertJsonPath('data.userId', null)->assertJsonPath('data.name', null)->getContent();
        $this->assertStringNotContainsString('Hidden', $body);
    }

    public function test_who_may_invite(): void
    {
        $invitation = $this->invitation();
        $strangers = [
            $this->userWithRole(Role::SectionEditor, $this->journal),
            $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]),
            $this->userWithRole(Role::Manager, Journal::factory()->create()),
        ];

        foreach ($strangers as $user) {
            Sanctum::actingAs($user);
            $this->invite(['email' => 'a@example.org'])->assertForbidden();
            $this->getJson(self::INVITATIONS)->assertForbidden();
            $this->getJson(self::INVITATIONS."/$invitation->id")->assertForbidden();
            $this->postJson(self::INVITATIONS."/$invitation->id/cancel")->assertForbidden();
        }

        $chemistry = Journal::factory()->create(['path' => 'chemistry']);
        Sanctum::actingAs($this->userWithRole(Role::Manager, $chemistry));
        $this->getJson("/api/v2/journals/chemistry/invitations/$invitation->id")->assertNotFound();
        $this->postJson("/api/v2/journals/chemistry/invitations/$invitation->id/cancel")->assertNotFound();
    }

    public function test_what_somebody_does_with_their_own_account_is_not_for_managers(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        Sanctum::actingAs($this->manager);

        foreach ([InvitationType::EmailChange, InvitationType::Registration, InvitationType::ReviewerAccess] as $type) {
            $invitation = Invitation::factory()->create(['type' => $type, 'context_id' => $this->journal->id, 'user_id' => $user->id, 'email' => null]);

            $this->getJson(self::INVITATIONS."/$invitation->id")->assertNotFound();
            $this->postJson(self::INVITATIONS."/$invitation->id/cancel")->assertNotFound();
            $this->assertSame(InvitationStatus::Pending, $invitation->fresh()->status);
        }
    }

    public function test_the_list_does_not_query_per_invitation(): void
    {
        Sanctum::actingAs($this->manager);
        $this->invitation();
        $few = $this->countQueries(fn () => $this->getJson(self::INVITATIONS)->assertOk());
        array_map(fn () => $this->invitation(), range(1, 5));

        $this->assertSame($few, $this->countQueries(fn () => $this->getJson(self::INVITATIONS)->assertOk()->assertJsonCount(6, 'data')));
    }

    // The person, on the page

    public function test_accepting_with_a_new_account(): void
    {
        $link = $this->sendTo('ana@example.org');

        $this->get($link->accept())->assertOk()->assertSee('name="username"', false)->assertSee('<meta name="referrer" content="same-origin">', false);
        $this->submit($link->accept(), [...self::ACCOUNT, 'username' => ''])->assertSessionHasErrors('username');
        $this->submit($link->accept(), [...self::ACCOUNT, 'email' => 'mallory@example.org', 'disabled' => 0])->assertOk();

        $user = User::findByEmail('ana@example.org');
        $this->assertSame('Ana Silva', $user->name());
        $this->assertNotNull($user->date_validated);
        $this->assertSame([$this->editors->id], $user->memberships()->active()->pluck('user_group_id')->all());
        $this->assertNull(User::findByEmail('mallory@example.org'));
        // They have just chosen the password.
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_an_invitation_is_good_for_one_time(): void
    {
        $link = $this->sendTo('ana@example.org');
        $this->submit($link->accept(), self::ACCOUNT)->assertOk();

        // Signed in already.
        $this->get($link->accept())->assertOk()->assertDontSee('<form', false)
            ->assertSee(url('physics/dashboard'))->assertDontSee(url('physics/login'))->assertDontSee(url('physics/user/register'));
        auth('web')->logout();
        $this->get($link->accept())->assertOk()->assertDontSee('<form', false)
            ->assertSee(url('physics/login'))->assertSee(url('physics/user/register'));
        $this->submit($link->accept(), [...self::ACCOUNT, 'username' => 'second'])->assertOk();
        $this->submit($link->decline())->assertOk();

        $this->assertNull(User::query()->where('username', 'second')->first());
        $this->assertSame(InvitationStatus::Accepted, $link->invitation->fresh()->status);

        // Not even after the role has ended.
        User::findByEmail('ana@example.org')->memberships()->update(['date_end' => now()->subDay()]);
        $this->submit($link->accept());
        $this->assertSame(1, User::findByEmail('ana@example.org')->memberships()->count());
    }

    public function test_wrong_keys(): void
    {
        $link = $this->sendTo('ana@example.org');
        $id = $link->invitation->id;
        parse_str((string) parse_url($link->decline(), PHP_URL_QUERY), $decline);
        parse_str((string) parse_url($this->sendTo('eva@example.org')->accept(), PHP_URL_QUERY), $another);

        // The key to decline does not accept, and that of another invitation does nothing.
        foreach (['', 'wrong', $link->invitation->key_hash, $decline['key'], $another['key']] as $key) {
            $this->get('/physics/invitation/accept?'.http_build_query(['id' => $id, 'key' => $key]))->assertNotFound();
            $this->post('/physics/invitation/accept', [...self::ACCOUNT, 'id' => $id, 'key' => $key])->assertNotFound();
        }
        foreach (['', 'wrong', $another['key']] as $key) {
            $this->post('/physics/invitation/decline', ['id' => $id, 'key' => $key])->assertNotFound();
        }
        $this->get('/physics/invitation/accept?id[]=1&key[]=2')->assertNotFound();

        // Nor does the right key in another journal.
        Journal::factory()->create(['path' => 'chemistry', 'supported_locales' => ['en']]);
        $this->get(str_replace('physics', 'chemistry', $link->accept()))->assertNotFound();
        $this->followingRedirects()->get(str_replace('physics', 'index', $link->accept()))->assertNotFound();
        $this->assertTrue($link->invitation->fresh()->isOpen());
    }

    public function test_an_invitation_ends(): void
    {
        $expired = $this->sendTo('ana@example.org');
        $this->travel(4)->days();
        $this->get($expired->accept())->assertOk()->assertDontSee('<form', false);
        $this->submit($expired->accept(), self::ACCOUNT);

        $replaced = $this->sendTo('ana@example.org');
        $this->sendTo('ANA@example.org');
        $this->submit($replaced->accept(), self::ACCOUNT);

        $declined = $this->sendTo('ana@example.org');
        $this->get($declined->decline())->assertOk();
        $this->assertTrue($declined->invitation->fresh()->isOpen(), 'Looking at the page changes nothing.');
        $this->submit($declined->decline())->assertOk();
        $this->assertSame(InvitationStatus::Declined, $declined->invitation->fresh()->status);
        $this->submit($declined->accept(), self::ACCOUNT);

        $this->assertNull(User::findByEmail('ana@example.org'));
    }

    public function test_the_inviter_must_still_be_allowed_to(): void
    {
        $link = $this->sendTo('ana@example.org');
        $this->manager->memberships()->update(['date_end' => now()]);

        $this->submit($link->accept(), self::ACCOUNT)->assertOk();

        $this->assertNull(User::findByEmail('ana@example.org'));
    }

    public function test_somebody_with_an_account_accepts_with_the_link(): void
    {
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $link = $this->sendTo($user);

        $this->get($link->accept())->assertOk()->assertDontSee('name="username"', false)->assertSee([$user->name(), $user->email]);
        // Data for an account changes nothing in the existing one.
        $this->submit($link->accept(), self::ACCOUNT)->assertOk();

        $this->assertContains($this->editors->id, $user->memberships()->active()->pluck('user_group_id'));
        $this->assertTrue(password_verify('secret-password', $user->fresh()->password));
        $this->assertGuest('web');
    }

    public function test_an_account_with_an_unconfirmed_address_does_not_catch_the_roles(): void
    {
        $mallory = User::factory()->create(['email' => 'ana@example.org', 'date_validated' => null]);
        $link = $this->sendTo('ana@example.org');

        $this->get($link->accept())->assertRedirect();
        $this->submit($link->accept())->assertOk();
        $this->assertSame(0, $mallory->memberships()->count());

        $this->actingAs($mallory, 'web');
        $this->submit($link->accept())->assertOk();
        $this->assertSame(1, $mallory->memberships()->count());
    }

    public function test_nobody_accepts_for_somebody_else(): void
    {
        $link = $this->sendTo($this->userWithRole(Role::Reader, $this->journal));
        $newcomer = $this->sendTo('ana@example.org');
        $other = User::factory()->create();
        $this->actingAs($other, 'web');

        foreach ([$link, $newcomer] as $invitation) {
            $this->get($invitation->accept())->assertOk()->assertSee('logout', false);
            $this->submit($invitation->accept(), self::ACCOUNT)->assertOk();
            $this->assertTrue($invitation->invitation->fresh()->isOpen());
        }

        $this->assertSame(0, $other->memberships()->count());
    }

    public function test_a_payload_with_a_group_of_another_journal_gives_nothing(): void
    {
        $theirs = $this->group(Role::Manager, Journal::factory()->create());
        $admins = UserGroup::factory()->create(['role_id' => Role::SiteAdmin, 'context_id' => null]);
        $link = app(SendInvitation::class)->handle(InvitationType::UserRoles, $this->journal, 'ana@example.org', $this->manager, [
            'userGroupsToAdd' => array_map(fn (UserGroup $group) => ['userGroupId' => $group->id], [$theirs, $admins, $this->editors]),
        ]);

        $this->submit($link->accept(), self::ACCOUNT)->assertOk();

        $this->assertSame([$this->editors->id], User::findByEmail('ana@example.org')->memberships()->pluck('user_group_id')->all());
    }

    public function test_the_privacy_statement_has_to_be_accepted(): void
    {
        $this->journal->update(['privacy_statement' => ['en' => 'We keep everything.']]);
        $link = $this->sendTo('ana@example.org');

        $this->submit($link->accept(), self::ACCOUNT)->assertSessionHasErrors('privacyConsent');
        $this->submit($link->accept(), [...self::ACCOUNT, 'privacyConsent' => 1])->assertSessionHasNoErrors();
        $this->assertNotNull(User::findByEmail('ana@example.org'));
    }

    // The person, in the API

    public function test_answering_in_the_api(): void
    {
        $link = $this->sendTo('ana@example.org');
        $url = self::INVITATIONS.'/'.$link->invitation->id;
        parse_str((string) parse_url($link->accept(), PHP_URL_QUERY), $query);
        $key = ['Invitation-Key' => $query['key']];
        $account = ['username' => 'ana', 'password' => 'a good password', 'givenName' => ['en' => 'Ana'], 'country' => 'PT'];

        $this->getJson("$url/answer")->assertNotFound();
        $this->getJson("$url/answer", ['Invitation-Key' => 'wrong'])->assertNotFound();
        $this->getJson("$url/answer", $key)->assertOk()->assertJsonPath('data.needsAccount', true)->assertJsonPath('data.obstacle', null)
            ->assertJsonPath('data.roles.0.name.en', (string) $this->editors->name->in('en'));

        $this->postJson("$url/accept", $account)->assertNotFound();
        $this->postJson("$url/accept", [...$account, 'password' => 'x'], $key)->assertUnprocessable();
        foreach (['email' => 'x@example.org', 'dateValidated' => '2020-01-01', 'userGroups' => [1], 'disabled' => false] as $property => $value) {
            $this->postJson("$url/accept", [...$account, $property => $value], $key)->assertUnprocessable();
        }
        $this->postJson("$url/accept", $account, $key)->assertNoContent();
        $this->postJson("$url/accept", [...$account, 'username' => 'second'], $key)->assertConflict();
        $this->postJson("$url/decline", [], $key)->assertConflict();
        $this->getJson("$url/answer", $key)->assertConflict();
        $this->assertSame(1, User::findByEmail('ana@example.org')->memberships()->count());
    }

    public function test_declining_in_the_api(): void
    {
        $link = $this->sendTo('ana@example.org');
        $url = self::INVITATIONS.'/'.$link->invitation->id.'/decline';

        $this->postJson($url, [], ['Invitation-Key' => 'wrong'])->assertNotFound();
        $this->postJson($url, [], ['Invitation-Key' => $link->invitation->declineKey()])->assertNoContent();
        $this->assertSame(InvitationStatus::Declined, $link->invitation->fresh()->status);
    }

    // The link for reviewers

    public function test_a_reviewer_gets_to_the_review_with_one_click(): void
    {
        [$review, $link] = $this->reviewLink();

        $this->get($link)->assertRedirect(url("physics/reviewer/submission/$review->submission_id?reviewId=$review->id"));
        $this->assertAuthenticatedAs($review->reviewer, 'web');
        // But not to something that lasts longer than the review.
        $this->withHeader('Referer', 'http://localhost')->postJson('/api/v2/journals/physics/me/tokens', ['name' => 'Script'])->assertStatus(423);

        // It works until the review is done.
        $this->signOut();
        $this->get($link)->assertRedirect();
        $this->signOut();
        $review->update(['date_completed' => now()]);
        $this->get($link)->assertOk();
        $this->assertGuest('web');
    }

    public function test_the_link_for_reviewers_is_not_a_way_into_other_accounts(): void
    {
        // Somebody who works for a journal, also another one, has to sign in.
        foreach ([[Role::Manager, $this->journal], [Role::SectionEditor, Journal::factory()->create()], [Role::SiteAdmin, null]] as [$role, $journal]) {
            [$review, $link] = $this->reviewLink();
            $this->giveRole($review->reviewer, $role, $journal);
            $this->get($link)->assertRedirectContains('/physics/login?source=');
            $this->assertGuest('web');
        }

        [$review, $link] = $this->reviewLink();
        $review->reviewer->update(['disabled' => true]);
        $this->get($link)->assertOk();
        $this->assertGuest('web');

        // The review was given to somebody else.
        [$review, $link] = $this->reviewLink();
        $review->update(['reviewer_id' => User::factory()->create()->id]);
        $this->get($link)->assertOk();
        $this->assertGuest('web');

        // The journal does not want it any more.
        [, $link] = $this->reviewLink();
        $this->journal->update(['reviewer_access_keys_enabled' => false]);
        $this->get($link)->assertOk();
        $this->assertGuest('web');
    }

    public function test_the_links_to_two_reviews_both_work(): void
    {
        $reviewer = $this->userWithRole(Role::Reviewer, $this->journal);
        [, $first] = $this->reviewLink($reviewer);
        [, $second] = $this->reviewLink($reviewer);

        foreach ([$first, $second] as $link) {
            $this->get($link)->assertRedirectContains('reviewId=');
        }
    }

    public function test_without_the_setting_the_address_has_no_key(): void
    {
        $this->journal->update(['reviewer_access_keys_enabled' => false]);
        $review = $this->review($this->userWithRole(Role::Reviewer, $this->journal));

        $this->assertStringNotContainsString('key=', app(InviteReviewer::class)->handle($review));
        $this->assertSame(0, Invitation::query()->count());
    }

    /** @return array{ReviewAssignment, string} */
    private function reviewLink(?User $reviewer = null): array
    {
        $this->journal->update(['reviewer_access_keys_enabled' => true, 'num_weeks_per_review' => 4]);
        $review = $this->review($reviewer ?? $this->userWithRole(Role::Reviewer, $this->journal));

        return [$review, app(InviteReviewer::class)->handle($review)];
    }

    private function review(User $reviewer): ReviewAssignment
    {
        $submission = Submission::factory()->create(['context_id' => $this->journal->id]);

        return ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'reviewer_id' => $reviewer->id])
            ->load('submission.context', 'reviewer');
    }

    private function sendTo(User|string $to)
    {
        return app(SendInvitation::class)->handle(InvitationType::UserRoles, $this->journal, $to, $this->manager, [
            'userGroupsToAdd' => [['userGroupId' => $this->editors->id]],
        ]);
    }

    private function invitation(): Invitation
    {
        return $this->sendTo($this->userWithRole(Role::Reader, $this->journal))->invitation;
    }

    /** @param array<string, mixed> $input */
    private function invite(array $input)
    {
        return $this->postJson(self::INVITATIONS, ['userGroups' => [['userGroupId' => $this->editors->id]], ...$input]);
    }

    private function group(Role $role, ?Journal $journal = null): UserGroup
    {
        return UserGroup::factory()->create(['role_id' => $role, 'context_id' => ($journal ?? $this->journal)->id]);
    }
}
