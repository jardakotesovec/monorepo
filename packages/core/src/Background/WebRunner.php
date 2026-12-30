<?php

namespace Pkp\Core\Background;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Queue\Factory as Queues;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Cron and queue worker for hosts that have neither: when a page has been sent,
 * the same process runs the tasks that are due and some of the waiting jobs.
 *
 * Only one process does so at a time. A site with a real worker and cron
 * switches it off with WEB_RUNNER=false.
 */
final readonly class WebRunner
{
    private const string LOCK = 'web-runner';

    private const string SCHEDULE_CHECKED = 'web-runner:schedule-checked';

    public function __construct(
        private Application $app,
        private Kernel $console,
        private Queues $queues,
        private Repository $cache,
        private OverdueTasks $tasks,
    ) {}

    public function run(): void
    {
        if (blank(config('app.key')) || ! config('pkp.web_runner.enabled') || config('pkp.sandbox') || $this->app->isDownForMaintenance()) {
            return;
        }

        try {
            $isScheduleDue = $this->isTimeForSchedule();

            if ($isScheduleDue || $this->hasJobs()) {
                // The lock is released at the end. Its time only matters if the process is killed.
                Cache::lock(self::LOCK, $this->seconds() * 2)->get(fn () => $this->work($isScheduleDue));
            }
        } catch (Throwable $exception) {
            // The page has been sent, so nobody would see the error.
            report($exception);
        }
    }

    private function work(bool $isScheduleDue): void
    {
        ignore_user_abort(true);
        $deadline = microtime(true) + $this->seconds();
        $this->leaveRequest();

        if ($isScheduleDue) {
            $this->tasks->run();
        }

        $secondsLeft = (int) ($deadline - microtime(true));

        if ($secondsLeft > 0 && $this->hasJobs()) {
            $this->console->call('queue:work', [
                '--stop-when-empty' => true,
                '--sleep' => 0,
                '--max-jobs' => config('pkp.web_runner.max_jobs'),
                '--max-time' => $secondsLeft,
                '--memory' => $this->megabytes(),
                '--tries' => 3,
                '--backoff' => 5,
            ]);
        }
    }

    /** The jobs have nothing to do with the visitor whose request this was. */
    private function leaveRequest(): void
    {
        Auth::forgetGuards();
        $this->app->make('session')->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app->forgetScopedInstances();
        $this->app->instance('request', Request::create(config('app.url')));
        $this->app->setLocale(config('app.locale'));
    }

    private function hasJobs(): bool
    {
        return $this->queues->connection()->pendingSize() > 0;
    }

    /** True once in every interval. */
    private function isTimeForSchedule(): bool
    {
        return $this->cache->add(self::SCHEDULE_CHECKED, true, config('pkp.web_runner.schedule_interval'));
    }

    private function seconds(): int
    {
        $limits = [config('pkp.web_runner.max_seconds'), (int) ini_get('max_execution_time')];

        return max(1, min(array_filter($limits, fn (int $limit) => $limit > 0) ?: [30]));
    }

    private function megabytes(): int
    {
        $limit = ini_parse_quantity(ini_get('memory_limit') ?: '-1');

        return $limit <= 0 ? 512 : (int) ($limit / 1024 ** 2 * config('pkp.web_runner.max_memory_percent') / 100);
    }
}
