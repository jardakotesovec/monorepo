<?php

namespace Pkp\Core\Enums;

/** Who sees whom during a review, stored in review_assignments.review_method. */
enum ReviewMethod: int
{
    /** The author does not see the reviewer. */
    case Anonymous = 1;

    /** Neither sees the other. */
    case DoubleAnonymous = 2;

    case Open = 3;

    public function hidesReviewer(): bool
    {
        return $this !== self::Open;
    }

    public function hidesAuthor(): bool
    {
        return $this === self::DoubleAnonymous;
    }
}
