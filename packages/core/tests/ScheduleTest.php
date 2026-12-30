<?php

namespace Pkp\Core\Tests;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** What the scheduler starts has to exist in each application. Otherwise its log gets the same error every day. */
final class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_task_that_is_due_runs(): void
    {
        $this->createSite();
        Queue::fake();
        Http::fake();

        $tasks = collect($this->app->make(Schedule::class)->events())->filter(fn (Event $task) => $task->filtersPass($this->app));

        $this->assertNotEmpty($tasks);
        $tasks->each(function (Event $task) {
            $task instanceof CallbackEvent
                ? $task->run($this->app)
                : $this->assertSame(0, Artisan::call(Str::after($task->command, "'artisan' ")), $task->command."\n".Artisan::output());
        });
    }
}
