<?php

use App\Http\Controllers\Api\SectionController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Section;

/* Included by routes/api.php inside journals/{journal}. */

Route::controller(SectionController::class)->prefix('sections')->name('sections.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Section::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [Section::class, 'context'])->name('store');
    Route::put('order', 'order')->can('manageSettings', 'context')->name('order');
    Route::get('{section}', 'show')->can('view', 'section')->name('show');
    Route::patch('{section}', 'update')->can('update', 'section')->name('update');
    Route::delete('{section}', 'destroy')->can('delete', 'section')->name('destroy');
});
