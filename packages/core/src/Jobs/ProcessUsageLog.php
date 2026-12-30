<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Pkp\Core\Models\Site;
use Pkp\Core\Usage\MonthlyUsage;
use Pkp\Core\Usage\UsageCounter;
use Pkp\Core\Usage\UsageFiles;

/**
 * Counts what readers opened on one day. The log stays where it is until that
 * is done, so whatever goes wrong, the next day tries it again.
 */
final class ProcessUsageLog implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $uniqueFor = 4 * 3600;

    /**
     * @param  string  $name  of the log, e.g. usage_events_20260131.log
     * @param  bool  $isRepeated  an administrator wants the month counted again
     */
    public function __construct(
        private readonly string $name,
        private readonly string $path,
        private readonly bool $isRepeated = false,
    ) {}

    public function uniqueId(): string
    {
        return $this->name;
    }

    /**
     * The queue gives a job to a second worker when the first one needs long for it, and both together would count twice.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->name)->dontRelease()->expireAfter($this->timeout)];
    }

    public function handle(UsageFiles $files, UsageCounter $counter, MonthlyUsage $months): void
    {
        $day = UsageFiles::dateOf($this->name);
        $firstDay = Site::current()->counterStart();

        // Done already by a job that ran twice.
        if (! $files->disk()->exists($this->path)) {
            return;
        }

        if (($firstDay !== null && $day->toDateString() < $firstDay) || (! $this->isRepeated && $months->isClosed($day))) {
            Log::warning("The usage log $this->name was not counted, because it is too old.");
            $files->reject($this->path);

            return;
        }

        $counter->count($this->name, $files->disk()->path($this->path), $day);
        $files->archive($this->path, (bool) Site::current()->compress_stats_logs);
        CompileMonthlyUsage::dispatch($day->format('Ym'));
    }
}
