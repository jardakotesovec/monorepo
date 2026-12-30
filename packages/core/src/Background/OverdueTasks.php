<?php

namespace Pkp\Core\Background;

use Cron\CronExpression;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Collection;
use Pkp\Core\Models\ScheduledTask;
use RuntimeException;
use Throwable;

/**
 * Runs the tasks of the schedule that should have run since they last did.
 *
 * `schedule:run` looks only at the present minute. That is right for cron, but
 * without it nobody may visit the site in the minute a task is due.
 */
final readonly class OverdueTasks
{
    public function __construct(
        private Application $app,
        private Kernel $console,
        private Dispatcher $events,
    ) {}

    public function run(): void
    {
        // Reads routes/console.php, which a web request has not done yet.
        $this->console->bootstrap();

        $lastRuns = ScheduledTask::all()->keyBy('name');

        foreach ($this->app->make(Schedule::class)->events() as $task) {
            if ($this->isOverdue($task, $lastRuns) && $task->filtersPass($this->app)) {
                $this->runTask($task);
            }
        }
    }

    /** @param Collection<string, ScheduledTask> $lastRuns */
    private function isOverdue(Event $task, Collection $lastRuns): bool
    {
        $name = TaskHistory::name($task);

        if (! $last = $lastRuns->get($name)) {
            // A new task waits for its time like any other. It is not overdue since for ever.
            ScheduledTask::query()->insertOrIgnore(['name' => $name, 'last_started_at' => now(), 'last_finished_at' => now()]);

            return false;
        }

        $timeZone = $task->timezone ?: config('app.timezone');
        $due = new CronExpression($task->expression)->getPreviousRunDate(now($timeZone), 0, true);

        return $last->last_started_at < $due;
    }

    private function runTask(Event $task): void
    {
        $this->events->dispatch(new ScheduledTaskStarting($task));
        $start = microtime(true);

        try {
            $exitCode = $this->execute($task);

            if ($exitCode !== 0) {
                throw new RuntimeException('The task ['.TaskHistory::name($task)."] failed with exit code [$exitCode].");
            }

            $this->events->dispatch(new ScheduledTaskFinished($task, microtime(true) - $start));
        } catch (Throwable $exception) {
            $this->events->dispatch(new ScheduledTaskFailed($task, $exception, microtime(true) - $start));
            report($exception);
        }
    }

    /** Commands run in this process: hosts without cron often do not allow to start another one. */
    private function execute(Event $task): int
    {
        $command = TaskHistory::artisanCommand($task);

        if ($command === null) {
            $task->run($this->app);

            return (int) $task->exitCode;
        }

        if ($task->shouldSkipDueToOverlapping()) {
            return 0;
        }

        $exitCode = 1;

        try {
            $task->callBeforeCallbacks($this->app);
            $exitCode = $this->console->call($command);
        } finally {
            $task->finish($this->app, $exitCode);
        }

        return $exitCode;
    }
}
