<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\GenreController;
use Pkp\Core\Http\Controllers\Api\LibraryFileController;
use Pkp\Core\Http\Controllers\Api\PublicImageController;
use Pkp\Core\Http\Controllers\Api\SubmissionFileContentController;
use Pkp\Core\Http\Controllers\Api\SubmissionFileController;
use Pkp\Core\Http\Controllers\Api\SubmissionFileRevisionController;
use Pkp\Core\Http\Controllers\Api\SubmissionLibraryFileController;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\SubmissionFile;

/* Included by routes/api.php inside contexts/{context}. */

Route::prefix('submissions/{submission}/files')->name('submissions.files.')->group(function () {
    Route::controller(SubmissionFileController::class)->group(function () {
        Route::get('/', 'index')->can('viewAny', [SubmissionFile::class, 'submission'])->name('index');
        // Whether a file can be added to the stage in the body is asked in the controller.
        Route::post('/', 'store')->can('viewAny', [SubmissionFile::class, 'submission'])->name('store');
        Route::get('{file}', 'show')->can('view', 'file')->name('show');
        Route::patch('{file}', 'update')->can('update', 'file')->name('update');
        Route::delete('{file}', 'destroy')->can('delete', 'file')->name('destroy');
        Route::post('{file}/copies', 'copy')->can('copy', 'file')->name('copy');
        Route::put('{file}/variant', 'linkVariant')->can('update', 'file')->name('variant');
    });

    Route::controller(SubmissionFileContentController::class)->group(function () {
        Route::get('archive', 'archive')->can('viewAny', [SubmissionFile::class, 'submission'])->name('archive');
        Route::get('{file}/content', 'show')->can('view', 'file')->name('content');
    });

    Route::controller(SubmissionFileRevisionController::class)->prefix('{file}/revisions')->name('revisions.')->group(function () {
        Route::get('/', 'index')->can('viewHistory', 'file')->name('index');
        Route::post('/', 'store')->can('revise', 'file')->name('store');
        Route::get('{revision}/content', 'content')->can('viewHistory', 'file')->name('content');
    });
});

Route::controller(SubmissionLibraryFileController::class)->prefix('submissions/{submission}/libraryFiles')
    ->name('submissions.libraryFiles.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [LibraryFile::class, 'submission'])->name('index');
        Route::post('/', 'store')->can('create', [LibraryFile::class, 'submission'])->name('store');
        Route::get('{libraryFile}', 'show')->can('view', 'libraryFile')->name('show');
        Route::patch('{libraryFile}', 'update')->can('update', 'libraryFile')->name('update');
        Route::delete('{libraryFile}', 'destroy')->can('delete', 'libraryFile')->name('destroy');
        Route::get('{libraryFile}/content', 'content')->can('view', 'libraryFile')->name('content');
    });

Route::controller(LibraryFileController::class)->prefix('libraryFiles')
    ->name('libraryFiles.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [LibraryFile::class, 'context'])->name('index');
        Route::post('/', 'store')->can('create', [LibraryFile::class, 'context'])->name('store');
        Route::get('{libraryFile}', 'show')->can('view', 'libraryFile')->name('show');
        Route::patch('{libraryFile}', 'update')->can('update', 'libraryFile')->name('update');
        Route::delete('{libraryFile}', 'destroy')->can('delete', 'libraryFile')->name('destroy');
        Route::get('{libraryFile}/content', 'content')->can('view', 'libraryFile')->name('content');
    });

Route::controller(GenreController::class)->prefix('genres')->name('genres.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Genre::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [Genre::class, 'context'])->name('store');
    Route::put('order', 'order')->can('create', [Genre::class, 'context'])->name('order');
    Route::post('restoreDefaults', 'restoreDefaults')->can('create', [Genre::class, 'context'])->name('restoreDefaults');
    Route::get('{genre}', 'show')->can('view', 'genre')->name('show');
    Route::patch('{genre}', 'update')->can('update', 'genre')->name('update');
    Route::delete('{genre}', 'destroy')->can('delete', 'genre')->name('destroy');
});

Route::post('publicImages', PublicImageController::class)->middleware('own')->name('publicImages.store');
