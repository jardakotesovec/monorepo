<?php

use App\Http\Controllers\Api\Publications\BodyTextController;
use App\Http\Controllers\Api\Publications\JatsController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. What a submission has here beside what every application has. */

Route::prefix('submissions/{submission}')->name('submissions.')->group(function () {
    Route::prefix('publications/{publication}')->name('publications.')->group(function () {
        Route::controller(BodyTextController::class)->prefix('bodyText')->name('bodyText.')->group(function () {
            Route::get('/', 'show')->can('viewDetails', 'publication')->name('show');
            Route::put('/', 'store')->can('manageFullText', 'publication')->name('store');
            Route::delete('/', 'destroy')->can('manageFullText', 'publication')->name('destroy');
            Route::post('galley', 'galley')->can('manageGalleys', 'publication')->name('galley');
        });

        Route::controller(JatsController::class)->prefix('jats')->name('jats.')->group(function () {
            Route::get('/', 'show')->can('viewDetails', 'publication')->name('show');
            Route::get('xml', 'xml')->can('viewDetails', 'publication')->name('xml');
            Route::put('/', 'store')->can('manageFullText', 'publication')->name('store');
            Route::delete('/', 'destroy')->can('manageFullText', 'publication')->name('destroy');
        });
    });
});
