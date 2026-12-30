<?php

use App\Http\Controllers\Api\SeriesController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Section as Series;

/* Included by routes/api.php inside presses/{context}. The core calls a series a section, and so does the address. */

Route::controller(SeriesController::class)->prefix('sections')->name('sections.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Series::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [Series::class, 'context'])->name('store');
    Route::put('order', 'order')->can('manageSettings', 'context')->name('order');
    Route::get('{section}', 'show')->can('view', 'section')->name('show');
    Route::patch('{section}', 'update')->can('update', 'section')->name('update');
    Route::delete('{section}', 'destroy')->can('delete', 'section')->name('destroy');
});
