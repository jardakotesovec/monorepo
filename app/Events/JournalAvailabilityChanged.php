<?php

namespace App\Events;

use App\Models\Journal;
use Illuminate\Foundation\Events\Dispatchable;

/** The journal went online or offline, see `$journal->enabled`. */
final readonly class JournalAvailabilityChanged
{
    use Dispatchable;

    public function __construct(public Journal $journal) {}
}
