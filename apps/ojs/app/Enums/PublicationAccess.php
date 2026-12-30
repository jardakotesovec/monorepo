<?php

namespace App\Enums;

use Pkp\Core\Models\Publication;

/** Who may read an article of a journal with subscriptions, stored in publications.access_status. */
enum PublicationAccess: int
{
    /** Whoever may read the issue. */
    case AsIssue = 0;
    case Open = 1;

    /** Null if the editor has not said. */
    public static function of(Publication $publication): ?self
    {
        return $publication->getAttribute('access_status');
    }
}
