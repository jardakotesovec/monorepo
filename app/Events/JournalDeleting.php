<?php

namespace App\Events;

use App\Models\Journal;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * The journal is about to be deleted, in the same transaction. The last moment
 * to read from it, or to delete what has no foreign key to it.
 */
final readonly class JournalDeleting
{
    use Dispatchable;

    public function __construct(public Journal $journal) {}
}
