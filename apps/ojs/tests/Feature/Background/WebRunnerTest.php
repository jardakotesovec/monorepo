<?php

namespace Tests\Feature\Background;

use Illuminate\Bus\Queueable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Background\WebRunner;
use Pkp\Core\Models\ScheduledTask;
use RuntimeException;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class WebRunnerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'queue.default' => 'database', 'pkp.web_runner.enabled' => true,
            // This process has the memory of all tests before it.
            'pkp.web_runner.max_memory_percent' => 1000,
        ]);
        // Only the tasks of the test.
        $this->app->instance(Schedule::class, new Schedule);
        CountingJob::$runs = 0;
    }

    public function test_it_runs_the_waiting_jobs(): void
    {
        CountingJob::dispatch();
        CountingJob::dispatch();

        $this->afterThePage();

        $this->assertSame(2, CountingJob::$runs);
        $this->assertDatabaseEmpty('jobs');
    }

    public function test_it_stops_at_the_limit(): void
    {
        config(['pkp.web_runner.max_jobs' => 1]);
        CountingJob::dispatch();
        CountingJob::dispatch();

        $this->afterThePage();

        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_a_job_that_fails_for_good_is_kept_as_failed(): void
    {
        FailingJob::dispatch();

        $this->afterThePage();

        $this->assertDatabaseEmpty('jobs');
        $this->assertDatabaseCount('failed_jobs', 1);
    }

    public function test_only_one_process_works(): void
    {
        CountingJob::dispatch();
        Cache::lock('web-runner', 60)->get();

        $this->afterThePage();

        $this->assertSame(0, CountingJob::$runs);
    }

    public function test_it_can_be_switched_off(): void
    {
        CountingJob::dispatch();

        config(['pkp.web_runner.enabled' => false]);
        $this->afterThePage();
        config(['pkp.web_runner.enabled' => true, 'pkp.sandbox' => true]);
        $this->afterThePage();

        $this->assertSame(0, CountingJob::$runs);
    }

    public function test_without_work_it_costs_one_query(): void
    {
        Cache::put('web-runner:schedule-checked', true);
        DB::enableQueryLog();

        $this->afterThePage();

        $this->assertCount(1, DB::getQueryLog());
    }

    public function test_a_task_that_was_missed_runs_with_the_next_visitor(): void
    {
        $runs = 0;
        app(Schedule::class)->call(function () use (&$runs) {
            $runs++;
        })->name('daily task')->daily()->withoutOverlapping();

        $this->travelTo('2026-03-10 12:00');
        $this->visit();
        $this->assertSame(0, $runs, 'A new task waits for its time.');

        $this->travelTo('2026-03-12 15:20');
        $this->visit();
        $this->visit();
        $this->assertSame(1, $runs);

        $task = ScheduledTask::query()->sole();
        $this->assertSame('daily task', $task->name);
        $this->assertSame('2026-03-12 15:20', $task->last_finished_at->format('Y-m-d H:i'));
        $this->assertNull($task->last_error);
    }

    public function test_commands_run_in_the_same_process(): void
    {
        $runs = 0;
        Artisan::command('test:count {--by=1}', function () use (&$runs) {
            $runs += (int) $this->option('by');
        });
        app(Schedule::class)->command('test:count --by=5')->hourly();

        $this->travelTo('2026-03-10 12:30');
        $this->visit();
        $this->travelTo('2026-03-10 13:01');
        $this->visit();

        $this->assertSame(5, $runs);
        $this->assertDatabaseHas('scheduled_tasks', ['name' => 'test:count --by=5']);
    }

    public function test_a_failing_task_does_not_stop_the_others(): void
    {
        $runs = 0;
        app(Schedule::class)->call(fn () => throw new RuntimeException('No network'))->name('broken')->hourly();
        app(Schedule::class)->call(function () use (&$runs) {
            $runs++;
        })->name('working')->hourly();

        $this->travelTo('2026-03-10 12:30');
        $this->visit();
        $this->travelTo('2026-03-10 13:01');
        $this->visit();

        $this->assertSame(1, $runs);
        $this->assertDatabaseHas('scheduled_tasks', ['name' => 'broken', 'last_error' => 'RuntimeException: No network']);
    }

    /** After the last look at the schedule was long enough ago. */
    private function visit(): void
    {
        Cache::forget('web-runner:schedule-checked');
        $this->afterThePage();
    }

    private function afterThePage(): void
    {
        app(WebRunner::class)->run();
    }
}

final class CountingJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public static int $runs = 0;

    public function handle(): void
    {
        self::$runs++;
    }
}

final class FailingJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public function handle(): void
    {
        throw new RuntimeException('This job always fails.');
    }
}
