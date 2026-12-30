<?php

namespace Pkp\Core\Enums;

/** What the editor made of a finished review, stored in review_assignments.considered. */
enum ReviewConsideration: int
{
    case New = 0;

    /** The confirmation was taken back. */
    case Unconsidered = 1;

    /** Confirmed again after it was taken back. */
    case Reconsidered = 2;
    case Considered = 3;

    /** Opened, but not confirmed yet. */
    case Viewed = 4;

    public function isConfirmed(): bool
    {
        return $this === self::Considered || $this === self::Reconsidered;
    }
}
