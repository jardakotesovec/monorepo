<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Models\Context;
use Pkp\Core\Oai\Tombstones;

/** Tells harvesters that all works of a context are gone, or back, after it went offline or online. */
final class UpdateTombstones implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(private readonly int $contextId)
    {
        $this->afterCommit();
    }

    public function handle(Tombstones $tombstones): void
    {
        $context = Context::query()->find($this->contextId);

        match ($context?->enabled) {
            true => $tombstones->opened($context),
            false => $tombstones->closed($context),
            null => null,
        };
    }
}
