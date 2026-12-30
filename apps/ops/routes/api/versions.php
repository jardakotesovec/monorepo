<?php

use App\Http\Controllers\Api\PreprintVersionController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside servers/{context}: what an editor does with a version of a preprint as a whole. */

Route::controller(PreprintVersionController::class)->prefix('submissions/{submission}/publications/{publication}')->name('submissions.publications.')->group(function () {
    Route::get('/', 'show')->can('view', 'publication')->name('show');
    Route::patch('/', 'update')->can('update', 'publication')->name('update');
    Route::post('versions', 'store')->can('createVersion', 'submission')->name('versions.store');
    Route::put('version', 'number')->can('number', 'publication')->name('version');

    Route::can('publish', 'publication')->group(function () {
        Route::get('publishing', 'publishing')->name('publishing');
        Route::post('publish', 'publish')->name('publish');
    });
    Route::post('unpublish', 'unpublish')->can('takeOffline', 'publication')->name('unpublish');
    // Authors can say it after the preprint was posted, too.
    Route::put('relation', 'relate')->can('update', 'submission')->name('relation');
});
