<?php

namespace Pkp\Core\Listeners;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Events\AccountCreated;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Events\MastheadVisibilityChanged;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Events\RolesEnded;
use Pkp\Core\Mail\Accounts;

/** Emails about accounts, roles and invitations. */
final class SendAccountMails
{
    public function handleAccountCreated(AccountCreated $event): void
    {
        Mail::to($event->user)->send(new Accounts\AccountCreated($event->context)->sentBy($event->creator)->answeredByContext());
    }

    public function handlePasswordResetRequested(PasswordResetRequested $event): void
    {
        Mail::to($event->user)->send(new Accounts\PasswordReset($event->context, $event->link()));
    }

    public function handleRolesEnded(RolesEnded $event): void
    {
        if ($event->notify && ! $event->user->disabled) {
            Mail::to($event->user)->send(new Accounts\RoleEnded($event->userGroups));
        }
    }

    public function handleMastheadVisibilityChanged(MastheadVisibilityChanged $event): void
    {
        $user = $event->membership->loadMissing('user')->user;

        if (! $user->disabled) {
            Mail::to($user)->send(new Accounts\MastheadVisibilityChanged($event->membership));
        }
    }

    public function handleInvitationSent(InvitationSent $event): void
    {
        $invitation = $event->invitation->loadMissing(['context', 'user', 'inviter']);
        $link = $event->link;

        $mail = match ($invitation->type) {
            InvitationType::UserRoles => new Accounts\InvitationToRoles($invitation, $link)->sentBy($invitation->inviter),
            InvitationType::Registration => $invitation->context
                ? new Accounts\ConfirmEmailForContext($invitation->context, $link->accept())
                : new Accounts\ConfirmEmailForSite($link->accept()),
            InvitationType::EmailChange => new Accounts\EmailChangeRequested($invitation->context, $invitation->address(), $link->accept(), $link->decline()),
            // Part of the emails about the review, see SignsReviewerIn.
            InvitationType::ReviewerAccess => null,
        };

        if ($mail === null) {
            return;
        }

        if ($event->message) {
            // The names of the roles have to be in the language that the inviter wrote in.
            $mail->written($event->message['subject'], $event->message['body'], app()->getLocale());
        }

        if ($invitation->type === InvitationType::EmailChange && $invitation->user) {
            Mail::to(new Address($invitation->address(), $invitation->user->name()))->send($mail);
            Mail::to($invitation->user)->send(new Accounts\EmailChangeNotice($invitation->context, $invitation->user, $invitation->address(), $link->decline()));

            return;
        }

        Mail::to($invitation->user ?? new Address($invitation->address(), $invitation->suggestedName($invitation->context?->primary_locale)))->send($mail);
    }
}
