<?php

namespace App\Events;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use Illuminate\Foundation\Events\Dispatchable;

/** What is published gets the names of the journal of this day, see JournalIdentity. It is not saved yet: a plugin can fill in what only it knows. */
final readonly class NotingJournalIdentity
{
    use Dispatchable;

    public function __construct(public Issue|Publication $published, public Journal $journal) {}
}
