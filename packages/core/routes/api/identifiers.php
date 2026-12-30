<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\IdentifierController;

/* Included by routes/api.php inside contexts/{context}. */

// Other identifiers than the DOI

Route::controller(IdentifierController::class)->prefix('identifiers')->name('identifiers.')->group(function () {
    Route::can('view', 'context')->group(function () {
        // Who may see and change an item depends on what it is, so the controller asks.
        Route::get('/', 'index')->name('index');
        Route::get('{identifiedKind}/{identifiedItem}', 'show')->name('show');
        Route::put('{identifiedKind}/{identifiedItem}/{identifier}', 'update')->name('update');
        Route::post('{identifiedKind}/{identifiedItem}/{identifier}/assign', 'assign')->name('assign');
        Route::post('{identifier}/complete', 'complete')->name('complete');
    });
    Route::delete('{identifier}', 'clear')->can('manageSettings', 'context')->name('clear');
});
