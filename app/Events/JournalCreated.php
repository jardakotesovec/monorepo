<?php

namespace App\Events;

use App\Models\Journal;
use Illuminate\Foundation\Events\Dispatchable;

/** The journal has all its defaults. Plugins can add theirs. */
final readonly class JournalCreated
{
    use Dispatchable;

    public function __construct(public Journal $journal) {}
}
