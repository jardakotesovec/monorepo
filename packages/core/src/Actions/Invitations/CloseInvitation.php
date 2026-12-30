<?php

namespace Pkp\Core\Actions\Invitations;

use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Invitation;

/** Ends an invitation without what it was for. */
final readonly class CloseInvitation
{
    public function __construct(private Audit $audit) {}

    /** @param InvitationStatus::Declined|InvitationStatus::Cancelled $as declined by the person, or withdrawn by the context */
    public function handle(Invitation $invitation, InvitationStatus $as): void
    {
        // In one statement, so that it cannot be accepted in between.
        if (Invitation::query()->open()->whereKey($invitation->id)->update(['status' => $as]) === 0) {
            throw new StateConflict('invitation_closed', __('invitation.api.error.invitationCantBeCanceled'));
        }

        $this->audit->record(
            $as === InvitationStatus::Declined ? AuditEvent::InvitationDeclined : AuditEvent::InvitationCancelled,
            ['invitationId' => $invitation->id, 'type' => $invitation->type->value],
        );
    }
}
