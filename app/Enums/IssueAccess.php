<?php

namespace App\Enums;

/** Who may read an issue of a journal with subscriptions. */
enum IssueAccess: int
{
    case Open = 1;
    case Subscription = 2;
}
