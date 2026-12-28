<?php

use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\FailedJobController;
use App\Http\Controllers\Api\PublicImageController;
use App\Http\Controllers\Api\QueuedJobController;
use App\Http\Controllers\Api\SiteController;
use App\Http\Controllers\Api\SiteLanguageController;
use App\Http\Controllers\Api\Statistics\SiteStatisticsController;
use App\Http\Controllers\Api\SystemController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Middleware\ConfirmedPassword;
use App\Http\Middleware\OwnerIsPresent;
use App\Models\Site;
use App\Rules\LocaleCode;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php. The administration of the site, for its administrators only. */

Route::prefix('site')->name('api.site.')
    ->middleware([OwnerIsPresent::class, ConfirmedPassword::class])
    ->can('manage', Site::class)
    ->group(function () {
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

        Route::get('statistics', SiteStatisticsController::class)->name('statistics');

        Route::controller(SystemController::class)->group(function () {
            Route::get('system', 'show')->name('system');
            Route::delete('cache', 'clearCache')->name('cache.clear');
            Route::delete('sessions', 'endAllSessions')->name('sessions.end');
        });

        Route::get('jobs', QueuedJobController::class)->name('jobs');
        Route::controller(FailedJobController::class)->prefix('failedJobs')->name('failedJobs.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::delete('/', 'destroyAll')->name('destroyAll');
            Route::post('retry', 'retryAll')->name('retryAll');
            Route::get('{failedJob}', 'show')->name('show');
            Route::post('{failedJob}/retry', 'retry')->name('retry');
            Route::delete('{failedJob}', 'destroy')->name('destroy');
        });
    });
