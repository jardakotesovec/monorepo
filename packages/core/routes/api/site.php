<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\CountryController;
use Pkp\Core\Http\Controllers\Api\FailedJobController;
use Pkp\Core\Http\Controllers\Api\PublicImageController;
use Pkp\Core\Http\Controllers\Api\QueuedJobController;
use Pkp\Core\Http\Controllers\Api\SiteController;
use Pkp\Core\Http\Controllers\Api\SiteLanguageController;
use Pkp\Core\Http\Controllers\Api\Statistics\SiteStatisticsController;
use Pkp\Core\Http\Controllers\Api\SystemController;
use Pkp\Core\Http\Controllers\Api\UploadController;
use Pkp\Core\Rules\LocaleCode;

/* Included by routes/api.php inside `site`. The administration of the site, for its administrators only. */

Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::patch('/', 'update')->name('update');
});

Route::get('countries', CountryController::class)->name('countries');
Route::post('uploads', [UploadController::class, 'store'])->name('uploads.store');
Route::post('publicImages', PublicImageController::class)->name('publicImages.store');

Route::controller(SiteLanguageController::class)->prefix('languages')->name('languages.')
    ->where(['locale' => LocaleCode::PATTERN])
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::patch('{locale}', 'update')->name('update');
        Route::delete('{locale}', 'destroy')->name('destroy');
    });

Route::controller(SystemController::class)->group(function () {
    Route::get('system', 'show')->name('system');
    Route::delete('cache', 'clearCache')->name('cache.clear');
    Route::delete('sessions', 'endAllSessions')->name('sessions.end');
});

Route::get('statistics', SiteStatisticsController::class)->name('statistics');

Route::get('jobs', QueuedJobController::class)->name('jobs');
Route::controller(FailedJobController::class)->prefix('failedJobs')->name('failedJobs.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::delete('/', 'destroyAll')->name('destroyAll');
    Route::post('retry', 'retryAll')->name('retryAll');
    Route::get('{failedJob}', 'show')->name('show');
    Route::post('{failedJob}/retry', 'retry')->name('retry');
    Route::delete('{failedJob}', 'destroy')->name('destroy');
});
