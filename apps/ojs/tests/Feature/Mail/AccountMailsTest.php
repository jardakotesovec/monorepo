<?php

namespace Tests\Feature\Mail;

use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\AccountCreated;
use Pkp\Core\Events\MastheadVisibilityChanged;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Events\RolesEnded;
use Pkp\Core\Mail\Accounts;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AccountMailsTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['contact_email' => 'journal@example.org']);
        $this->user = $this->userWithRole(Role::Author, $this->journal);
        Mail::fake();
    }

    public function test_events_of_accounts_and_roles_send_emails(): void
    {
        $membership = $this->user->memberships()->with('userGroup')->first();
        $userGroups = $this->journal->userGroups()->whereKey($membership->user_group_id)->get();

        event(new AccountCreated($this->user, $this->journal, User::factory()->create()));
        event(new RolesEnded($this->user, $userGroups, notify: true));
        event(new RolesEnded($this->user, $userGroups, notify: false));
        event(new MastheadVisibilityChanged($membership));

        foreach ([Accounts\AccountCreated::class, Accounts\RoleEnded::class, Accounts\MastheadVisibilityChanged::class] as $mail) {
            Mail::assertQueued($mail, fn ($mail) => $mail->hasTo($this->user->email));
        }
        Mail::assertQueuedCount(3);
        Mail::assertQueued(Accounts\AccountCreated::class, fn ($mail) => $mail->hasReplyTo('journal@example.org'));

        // Who cannot sign in has no use for news about their roles.
        $this->user->update(['disabled' => true]);
        event(new RolesEnded($this->user, $userGroups, notify: true));
        event(new MastheadVisibilityChanged($membership->refresh()));
        Mail::assertQueuedCount(3);
    }

    public function test_the_link_for_a_new_password_is_in_the_email(): void
    {
        $event = new PasswordResetRequested($this->user, $this->journal, 'token-123');
        event($event);

        Mail::assertQueued(Accounts\PasswordReset::class, fn ($mail) => $mail->hasTo($this->user->email) && str_contains($mail->render(), e($event->link())));
    }

    public function test_a_new_address_is_confirmed_there_and_the_present_one_is_told(): void
    {
        $link = app(SendInvitation::class)->handle(InvitationType::EmailChange, $this->journal, $this->user, payload: ['newEmail' => 'new@example.org']);

        Mail::assertQueued(Accounts\EmailChangeRequested::class, fn ($mail) => $mail->hasTo('new@example.org')
            && str_contains($mail->render(), e($link->accept())) && str_contains($mail->render(), e($this->user->name())));
        Mail::assertQueued(Accounts\EmailChangeNotice::class, fn ($mail) => $mail->hasTo($this->user->email)
            && ! str_contains($mail->render(), e($link->accept())) && str_contains($mail->render(), e($link->decline()))
            && ! str_contains($mail->render(), '{$'));
    }

    public function test_an_invitation_to_a_role_can_be_written_by_the_inviter(): void
    {
        $inviter = $this->userWithRole(Role::Manager, $this->journal);
        $group = $this->giveRole(User::factory()->create(), Role::SectionEditor, $this->journal);

        $link = app(SendInvitation::class)->handle(InvitationType::UserRoles, $this->journal, 'new@example.org', $inviter, [
            'userGroupsToAdd' => [['userGroupId' => $group->id, 'dateStart' => '2030-01-01', 'dateEnd' => null, 'masthead' => true]],
        ], message: ['subject' => 'Join us', 'body' => '{$rolesAdded} {$acceptUrl}']);

        Mail::assertQueued(Accounts\InvitationToRoles::class, fn ($mail) => $mail->hasTo('new@example.org')
            && str_contains($mail->render(), e((string) $group->name))
            && str_contains($mail->render(), e($link->accept()))
            && $mail->subject === 'Join us');
    }

    public function test_an_invitation_speaks_one_language_and_of_the_masthead_only_if_the_role_is_on_it(): void
    {
        $this->journal->update(['supported_locales' => ['fr_CA', 'en'], 'primary_locale' => 'fr_CA', 'enable_enrollment_masthead' => true]);
        $inviter = $this->userWithRole(Role::Manager, $this->journal);
        $offer = function (bool $isListed) use ($inviter): string {
            $group = $this->giveRole(User::factory()->create(), Role::SectionEditor, $this->journal);
            $group->update(['name' => ['en' => 'Section editor', 'fr_CA' => 'Rédacteur'], 'masthead' => $isListed]);
            app(SendInvitation::class)->handle(InvitationType::UserRoles, $this->journal, 'new@example.org', $inviter, [
                'userGroupsToAdd' => [['userGroupId' => $group->id, 'dateStart' => '2030-01-01', 'dateEnd' => null, 'masthead' => true]],
                'givenName' => ['en' => 'Eve', 'fr_CA' => 'Eva'], 'familyName' => ['en' => 'English', 'fr_CA' => "d'Anglais"],
            ], message: ['subject' => 'Join us', 'body' => 'Dear {$recipientName}, {$rolesAdded} {$acceptUrl}']);

            return Mail::queued(Accounts\InvitationToRoles::class)->last()->render();
        };

        $listed = $offer(true);
        $this->assertStringContainsString('with the role Section editor', $listed);
        // Newcomers are greeted in the language of the journal.
        $this->assertStringContainsString('Dear Eva d', $listed);
        $this->assertStringNotContainsString('Rédacteur', $listed);
        $this->assertStringNotContainsString('masthead', $offer(false));
    }
}
