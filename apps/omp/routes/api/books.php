<?php

use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\ChapterController;
use App\Http\Controllers\Api\CodeListController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductPartController;
use App\Http\Controllers\Api\PublicationFormatController;
use App\Http\Controllers\Api\RepresentativeController;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\Publications\PartOrderController;

/* Included by routes/api.php inside presses/{context}. What a submission has here beside what every application has. */

// The kind of book, and whether its chapters have dates. That is the same in all versions.
Route::patch('submissions/{submission}/book', [BookController::class, 'update'])->can('changeLanguage', 'submission')->name('submissions.book');

// The codes of ONIX with their names, for the forms about the book trade.
Route::get('codeLists', CodeListController::class)->middleware('public')->name('codeLists');

// Agents and suppliers, the same in all versions. For everybody who works on the book: marketing is the task of an assistant.
Route::controller(RepresentativeController::class)->prefix('submissions/{submission}/representatives')->can('viewWorkflow', 'submission')->name('submissions.representatives.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->name('store');
    Route::patch('{representative}', 'update')->name('update');
    Route::delete('{representative}', 'destroy')->name('destroy');
});

Route::prefix('submissions/{submission}/publications/{publication}')->name('submissions.publications.')->group(function () {
    Route::prefix('chapters')->name('chapters.')->group(function () {
        Route::controller(ChapterController::class)->group(function () {
            Route::get('/', 'index')->can('viewDetails', 'publication')->name('index');
            Route::post('/', 'store')->can('update', 'publication')->name('store');
            Route::get('{chapter}', 'show')->can('viewDetails', 'publication')->name('show');
            Route::patch('{chapter}', 'update')->can('update', 'publication')->name('update');
            Route::delete('{chapter}', 'destroy')->can('update', 'publication')->name('destroy');
        });
        Route::put('order', PartOrderController::class)->can('update', 'publication')->name('order');
    });

    Route::prefix('publicationFormats')->name('publicationFormats.')->group(function () {
        Route::controller(PublicationFormatController::class)->group(function () {
            Route::get('/', 'index')->can('viewDetails', 'publication')->name('index');
            Route::post('/', 'store')->can('manageGalleys', 'publication')->name('store');
            Route::get('{publicationFormat}', 'show')->can('viewDetails', 'publication')->name('show');
            Route::patch('{publicationFormat}', 'update')->can('manageGalleys', 'publication')->name('update');
            Route::delete('{publicationFormat}', 'destroy')->can('manageGalleys', 'publication')->name('destroy');
            Route::put('{publicationFormat}/files/{file}/terms', 'setTerms')->can('manageGalleys', 'publication')->name('terms');
        });
        Route::prefix('{publicationFormat}/product')->can('manageGalleys', 'publication')->name('product.')->group(function () {
            Route::get('/', [ProductController::class, 'show'])->name('show');
            Route::patch('/', [ProductController::class, 'update'])->name('update');
            Route::controller(ProductPartController::class)->prefix('{part}')->whereIn('part', PublicationFormat::PRODUCT_PARTS)->name('parts.')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::patch('{entry}', 'update')->name('update');
                Route::delete('{entry}', 'destroy')->name('destroy');
            });
        });
        Route::put('order', PartOrderController::class)->can('manageGalleys', 'publication')->name('order');
    });
});
