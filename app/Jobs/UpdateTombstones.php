<?php

namespace App\Jobs;

use App\Models\Journal;
use App\Oai\Tombstones;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells harvesters that all articles of a journal are gone, or back, after it went offline or online. */
final class UpdateTombstones implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(private readonly int $journalId)
    {
        $this->afterCommit();
    }

    public function handle(Tombstones $tombstones): void
    {
        $journal = Journal::query()->find($this->journalId);

        match ($journal?->enabled) {
            true => $tombstones->opened($journal),
            false => $tombstones->closed($journal),
            null => null,
        };
    }
}
