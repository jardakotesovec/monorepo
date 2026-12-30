<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\Statistics\ContextStatisticsController;
use Pkp\Core\Http\Controllers\Api\Statistics\PublicationStatisticsController;
use Pkp\Core\Http\Controllers\Api\Statistics\ReportController;

/* Included by routes/api.php inside contexts/{context}. */

Route::prefix('statistics')->name('statistics.')->can('viewStatistics', 'context')->group(function () {
    Route::controller(PublicationStatisticsController::class)->prefix('publications')->name('publications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('timeline', 'timeline')->name('timeline');
        Route::get('files', 'files')->name('files');
        Route::get('countries', 'countries')->name('countries');
        Route::get('regions', 'regions')->name('regions');
        Route::get('cities', 'cities')->name('cities');
    });

    Route::controller(ContextStatisticsController::class)->group(function () {
        Route::get('context', 'views')->name('context');
        Route::get('context/timeline', 'timeline')->name('context.timeline');
        Route::get('editorial', 'editorial')->name('editorial');
        Route::get('users', 'users')->name('users');
        Route::get('counter', 'counter')->can('viewCounterReports', 'context')->name('counter');
    });
});

// Who manages subscriptions has a report without seeing the other statistics.
Route::controller(ReportController::class)->prefix('statistics/reports')->name('statistics.reports.')->group(function () {
    Route::get('/', 'index')->can('viewReports', 'context')->name('index');
    Route::get('{statisticsReport}', 'show')->can('viewReport', ['context', 'statisticsReport'])->name('show');
});
