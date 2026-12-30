<?php

use Illuminate\Support\Facades\Schedule;
use Pkp\Core\Console\Commands\ProcessUsage;
use Pkp\Core\Jobs\SendStatisticsReport;
use Pkp\Core\Jobs\UpdateGeoDatabase;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/* What readers open and what editors do, for the statistics. */

// What readers have opened yesterday.
Schedule::command(ProcessUsage::class)->dailyAt('00:30')->withoutOverlapping();

// What the editors did last month, in contexts that want that.
Schedule::call(fn () => Context::query()->where('enabled', 1)->get()
    ->filter(fn (Context $context) => $context->editorial_stats_email)
    ->each(fn (Context $context) => SendStatisticsReport::dispatch($context, now()->subMonthNoOverflow()->format('Y-m'))))->name('statistics:report')
    ->monthly()
    ->withoutOverlapping()
    ->when(fn () => ! config('pkp.sandbox'));

// Where they are. The database comes out at the start of a month.
Schedule::job(new UpdateGeoDatabase)->monthlyOn(3, '02:00')
    ->when(fn () => ! config('pkp.sandbox') && (Site::query()->first()->enable_geo_usage_stats ?? 'disabled') !== 'disabled');
