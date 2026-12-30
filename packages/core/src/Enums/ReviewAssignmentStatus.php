<?php

namespace Pkp\Core\Enums;

/** Where a review assignment stands. Worked out by ReviewAssignment::status(), not stored. */
enum ReviewAssignmentStatus: string
{
    case AwaitingResponse = 'awaitingResponse';

    /** Asked again after the reviewer had declined. */
    case RequestResent = 'requestResent';
    case ResponseOverdue = 'responseOverdue';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Accepted = 'accepted';
    case ReviewOverdue = 'reviewOverdue';

    /** Handed in, but no editor has opened it. */
    case Received = 'received';
    case Viewed = 'viewed';

    /** Confirmed by an editor. */
    case Complete = 'complete';
    case Thanked = 'thanked';

    /** The reviewer has handed in the review. */
    public function isReviewSubmitted(): bool
    {
        return in_array($this, [self::Received, self::Viewed, self::Complete, self::Thanked], true);
    }
}
