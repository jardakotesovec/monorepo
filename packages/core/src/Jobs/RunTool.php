<?php

namespace Pkp\Core\Jobs;

use DateTimeInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\ImportExport\Progress;
use Pkp\Core\ImportExport\Runner;
use Pkp\Core\Models\ToolRun;

/**
 * Lets an import or export run. It can take longer than the queue waits before
 * it gives the job to another worker, so this looks first whether somebody is
 * on it. What was finished is never done again.
 */
final class RunTool implements ShouldQueue
{
    use Queueable;

    public int $timeout = 6 * 3600;

    /** If a worker is stopped in the middle, or the server is out of memory, it starts again so many times. */
    private const int STARTS = 3;

    public bool $deleteWhenMissingModels = true;

    public function __construct(private readonly ToolRun $run)
    {
        $this->afterCommit();
    }

    /** It may wait for others as often as it has to. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addDays(2);
    }

    public function handle(Runner $runner, Progress $progress): void
    {
        if ($this->run->status->isFinished()) {
            return;
        }

        if ($progress->of($this->run) !== null) {
            $this->release(60);

            return;
        }

        if ($this->run->status === ToolRunStatus::Running && $this->run->starts >= self::STARTS) {
            $runner->giveUp($this->run);

            return;
        }

        // Where there is no worker, the end of a request does this.
        set_time_limit(0);

        if (! $runner->handle($this->run)) {
            $this->release(60);
        }
    }

    public function failed(): void
    {
        if (! $this->run->refresh()->status->isFinished()) {
            app(Runner::class)->giveUp($this->run);
        }
    }
}
