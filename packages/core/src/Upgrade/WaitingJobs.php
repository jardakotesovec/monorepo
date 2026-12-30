<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Contracts\Queue\Factory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Queue\Jobs\InspectedJob;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Background\JobPayload;
use Pkp\Core\Models\QueuedJob;

/**
 * Jobs in the queue when another version takes the place of the last one. They are written down with their classes, so
 * nobody could run them as soon as one of these has another name.
 */
final readonly class WaitingJobs
{
    public function __construct(private Factory $queues) {}

    /**
     * What stops an upgrade. Those whose time has not come can stay if this version can run them.
     *
     * @return Collection<int, JobPayload>
     */
    public function beforeUpgrade(): Collection
    {
        return $this->due()->concat($this->later()->filter($this->isLost(...)));
    }

    /** @return Collection<int, JobPayload> those that no worker of this version can do */
    public function lost(): Collection
    {
        return $this->due()->concat($this->later())->filter($this->isLost(...));
    }

    /** Deletes the lost ones from the database. In another queue they fail, and the administration shows them among the failed jobs. */
    public function deleteLost(): int
    {
        $ids = QueuedJob::query()->lazyById(200)->filter(fn (QueuedJob $job) => $this->isLost(new JobPayload($job->payload)))->pluck('id')->all();

        foreach (array_chunk($ids, 500) as $chunk) {
            QueuedJob::query()->whereKey($chunk)->delete();
        }

        return count($ids);
    }

    /** @return Collection<int, JobPayload> those that a worker does now or next */
    private function due(): Collection
    {
        return $this->jobs(fn (Builder $jobs) => $jobs->whereNotNull('reserved_at')->orWhere('available_at', '<=', now()->timestamp), 'allReservedJobs', 'allPendingJobs');
    }

    /** @return Collection<int, JobPayload> */
    private function later(): Collection
    {
        return $this->jobs(fn (Builder $jobs) => $jobs->whereNull('reserved_at')->where('available_at', '>', now()->timestamp), 'allDelayedJobs');
    }

    /**
     * Version 3 has them in the database, whatever the configuration of this one says. There they are read as they are:
     * Laravel cannot list one that is no JSON.
     *
     * @param  callable(Builder<QueuedJob>): mixed  $inDatabase
     * @param  string  ...$methods  that find the same in another queue
     * @return Collection<int, JobPayload>
     */
    private function jobs(callable $inDatabase, string ...$methods): Collection
    {
        // Before 3.4 there were none.
        $stored = Schema::hasTable('jobs') ? QueuedJob::query()->tap($inDatabase)->pluck('payload') : collect();
        $elsewhere = config('queue.connections.'.config('queue.default').'.driver') === 'database' ? [] : $methods;

        return $stored->toBase()
            ->concat(collect($elsewhere)->flatMap(fn (string $method) => $this->queues->connection()->$method()->map(fn (InspectedJob $job) => $job->payload)))
            ->map(fn (?array $payload) => new JobPayload($payload));
    }

    private function isLost(JobPayload $job): bool
    {
        return ! $job->canRun();
    }
}
