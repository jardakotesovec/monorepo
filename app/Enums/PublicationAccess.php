<?php

namespace App\Enums;

/** Who may read an article of a journal with subscriptions, stored in publications.access_status. */
enum PublicationAccess: int
{
    /** Whoever may read the issue. */
    case AsIssue = 0;
    case Open = 1;
}
