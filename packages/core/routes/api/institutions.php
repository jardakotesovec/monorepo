<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\InstitutionController;
use Pkp\Core\Models\Institution;

/* Included by routes/api.php inside contexts/{context}. */

Route::controller(InstitutionController::class)->prefix('institutions')->name('institutions.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Institution::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [Institution::class, 'context'])->name('store');
    Route::get('{institution}', 'show')->can('view', 'institution')->name('show');
    Route::patch('{institution}', 'update')->can('update', 'institution')->name('update');
    Route::delete('{institution}', 'destroy')->can('delete', 'institution')->name('destroy');
});
