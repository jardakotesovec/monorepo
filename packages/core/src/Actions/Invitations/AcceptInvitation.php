<?php

namespace Pkp\Core\Actions\Invitations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Invitations\OfferedRole;
use Pkp\Core\Invitations\OpenInvitation;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\User;

/** Does what the invitation was for. An invitation can be accepted once. */
final readonly class AcceptInvitation
{
    public function __construct(private AssignRole $assignRole, private Audit $audit) {}

    /**
     * @param  array<string, mixed>  $account  attributes of the new account, if the person has none
     * @param  bool  $wantsNews  the new user agrees to mails about new issues and announcements
     */
    public function handle(OpenInvitation $open, array $account = [], bool $wantsNews = false): User
    {
        if ($open->obstacle() !== null) {
            throw new StateConflict('wrong_user', __('acceptInvitation.authorization.message'));
        }

        return DB::transaction(function () use ($open, $account, $wantsNews) {
            $invitation = $this->claim($open->invitation);
            $user = $open->account;

            switch ($invitation->type) {
                case InvitationType::UserRoles:
                    $user ??= $this->createAccount($open, $account, $wantsNews);
                    $this->assignRoles($user, $open);
                    break;

                case InvitationType::EmailChange:
                    $this->changeEmail($user, $invitation->payload['newEmail']);
                    break;

                case InvitationType::Registration:
                    $user->update(['disabled' => false, 'disabled_reason' => null, 'date_validated' => now()]);
                    $this->audit->record(AuditEvent::UserEnabled, ['targetUserId' => $user->id]);
                    break;

                case InvitationType::ReviewerAccess:
                    // The link works until the review is done, so there is nothing to accept.
                    throw new StateConflict('invitation_closed', __('invitation.unavailable.description'));
            }

            $this->audit->record(AuditEvent::InvitationAccepted, ['invitationId' => $invitation->id, 'type' => $invitation->type->value, 'targetUserId' => $user->id]);

            return $user;
        });
    }

    /** Of two requests at the same time, the second waits here and then finds the invitation answered. */
    private function claim(Invitation $invitation): Invitation
    {
        $claimed = Invitation::query()->open()->lockForUpdate()->find($invitation->id)
            ?? throw new StateConflict('invitation_closed', __('invitation.unavailable.description'));

        $claimed->update(['status' => InvitationStatus::Accepted]);

        return $claimed;
    }

    /** @param array<string, mixed> $account */
    private function createAccount(OpenInvitation $open, array $account, bool $wantsNews): User
    {
        $user = User::create([
            ...$account,
            'email' => $open->invitation->email,
            // The link came to this address.
            'date_validated' => now(),
        ]);

        if (! $wantsNews) {
            NotificationOptOut::fromNews($user, [$open->invitation->context]);
        }

        $this->audit->record(AuditEvent::UserCreated, ['targetUserId' => $user->id]);

        return $user;
    }

    private function assignRoles(User $user, OpenInvitation $open): void
    {
        $present = $user->memberships()->notEnded()->pluck('user_group_id');

        $open->roles()
            ->reject(fn (OfferedRole $role) => $present->contains($role->userGroup->id) || $role->until?->isPast())
            ->each(fn (OfferedRole $role) => $this->assignRole->handle($user, $role->userGroup, $role->from, $role->until, $role->masthead));
    }

    private function changeEmail(User $user, string $email): void
    {
        // Somebody else may have taken it since.
        if (User::findByEmail($email)?->isNot($user)) {
            throw new StateConflict('email_in_use', __('user.register.form.emailExists'));
        }

        Password::deleteToken($user);
        $user->update(['email' => $email, 'date_validated' => now()]);
        $this->audit->record(AuditEvent::UserEmailChanged, ['targetUserId' => $user->id]);
    }
}
