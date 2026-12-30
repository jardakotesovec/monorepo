<?php

use App\Http\Controllers\Api\Publications\ArticlePublishingController;
use App\Http\Controllers\Api\Publications\ArticleVersionController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{context}: what an editor does with a version of an article as a whole. */

Route::prefix('submissions/{submission}/publications/{publication}')->name('submissions.publications.')->group(function () {
    Route::controller(ArticleVersionController::class)->group(function () {
        Route::get('/', 'show')->can('view', 'publication')->name('show');
        Route::patch('/', 'update')->can('update', 'publication')->name('update');
        Route::post('versions', 'store')->can('createVersion', 'submission')->name('versions.store');
        Route::put('version', 'number')->can('number', 'publication')->name('version');
    });

    Route::controller(ArticlePublishingController::class)->can('publish', 'publication')->group(function () {
        Route::get('publishing', 'show')->name('publishing');
        Route::post('publish', 'publish')->name('publish');
        Route::post('unpublish', 'unpublish')->name('unpublish');
    });
});
