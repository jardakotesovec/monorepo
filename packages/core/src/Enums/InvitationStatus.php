<?php

namespace Pkp\Core\Enums;

/** Stored in invitations.status. */
enum InvitationStatus: string
{
    /** Being prepared by the inviter, not sent yet. */
    case Draft = 'INITIALIZED';

    /** Sent, waiting for an answer. */
    case Pending = 'PENDING';

    case Accepted = 'ACCEPTED';
    case Declined = 'DECLINED';

    /** Withdrawn by the inviter. */
    case Cancelled = 'CANCELLED';
}
