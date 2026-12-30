<?php

use App\Http\Controllers\Api\BookVersionController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside presses/{context}: what an editor does with a version of a book as a whole. */

Route::controller(BookVersionController::class)->prefix('submissions/{submission}/publications/{publication}')->name('submissions.publications.')->group(function () {
    Route::get('/', 'show')->can('view', 'publication')->name('show');
    Route::patch('/', 'update')->can('update', 'publication')->name('update');
    Route::post('versions', 'store')->can('createVersion', 'submission')->name('versions.store');
    Route::put('version', 'number')->can('number', 'publication')->name('version');

    Route::can('publish', 'publication')->group(function () {
        Route::get('publishing', 'publishing')->name('publishing');
        Route::post('publish', 'publish')->name('publish');
        Route::post('unpublish', 'unpublish')->name('unpublish');
    });
});
