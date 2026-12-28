<?php

namespace App\Enums;

/** What can be done with the DOIs of many submissions and issues at once. */
enum DoiAction: string
{
    /** Give a DOI to what has none. */
    case Assign = 'assign';

    /** They were registered by hand. */
    case MarkRegistered = 'markRegistered';
    case MarkUnregistered = 'markUnregistered';

    /** What the agency knows is out of date. */
    case MarkStale = 'markStale';
    case Deposit = 'deposit';
}
