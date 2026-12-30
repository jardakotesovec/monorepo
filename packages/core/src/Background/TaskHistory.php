<?php

namespace Pkp\Core\Background;

use Illuminate\Console\Application;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Str;
use Pkp\Core\Models\ScheduledTask;
use Pkp\Core\Support\ErrorSummary;

/** Notes when each task of the schedule ran, whether cron or a visitor started it. */
final class TaskHistory
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(ScheduledTaskStarting::class, [self::class, 'started']);
        $events->listen(ScheduledTaskFinished::class, [self::class, 'finished']);
        $events->listen(ScheduledTaskFailed::class, [self::class, 'failed']);
    }

    public function started(ScheduledTaskStarting $event): void
    {
        ScheduledTask::query()->updateOrCreate(
            ['name' => self::name($event->task)],
            ['last_started_at' => now(), 'last_finished_at' => null, 'last_error' => null],
        );
    }

    public function finished(ScheduledTaskFinished $event): void
    {
        ScheduledTask::query()->whereKey(self::name($event->task))->update(['last_finished_at' => now()]);
    }

    public function failed(ScheduledTaskFailed $event): void
    {
        ScheduledTask::query()->whereKey(self::name($event->task))->update([
            'last_finished_at' => now(),
            'last_error' => ErrorSummary::of($event->exception),
        ]);
    }

    /** The same wherever it runs. A command as such starts with the path of PHP. */
    public static function name(Event $task): string
    {
        return Str::limit(self::artisanCommand($task) ?? $task->getSummaryForDisplay(), 255, '');
    }

    /** "queue:prune-failed --hours=24", or null if the task is something else than an Artisan command. */
    public static function artisanCommand(Event $task): ?string
    {
        $prefix = Application::formatCommandString('');

        return ! $task instanceof CallbackEvent && str_starts_with((string) $task->command, $prefix)
            ? substr($task->command, strlen($prefix))
            : null;
    }
}
