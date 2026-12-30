<?php

namespace Pkp\Core\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Reports\CounterReport;
use Pkp\Core\Reports\Reports;
use Pkp\Core\Reports\UserReport;

/** The reports that every application has, and how addresses name reports. */
final class StatisticsServiceProvider extends ServiceProvider
{
    public function boot(Extensions $extensions): void
    {
        $extensions->add(Report::class, CounterReport::class);
        $extensions->add(Report::class, UserReport::class);

        // A report that is switched on in the context. "report" is one about a comment.
        Route::bind('statisticsReport', fn (string $name) => $this->app->make(Reports::class)->find($name) ?? abort(404));

        // A report of COUNTER, by its short name.
        Route::bind('reportType', fn (string $name) => array_find($this->app->make(CounterReports::class)->all(), fn (ReportType $type) => $type->name === $name) ?? abort(404));
    }
}
