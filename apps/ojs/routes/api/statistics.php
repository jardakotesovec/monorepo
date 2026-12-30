<?php

use App\Http\Controllers\Api\Statistics\IssueStatisticsController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{context}. The other statistics are in the core. */

Route::controller(IssueStatisticsController::class)->prefix('statistics/issues')->name('statistics.issues.')->can('viewStatistics', 'context')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('timeline', 'timeline')->name('timeline');
});
