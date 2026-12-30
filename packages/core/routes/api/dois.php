<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\DoiController;

/* Included by routes/api.php inside contexts/{context}. */

Route::controller(DoiController::class)->prefix('dois')->name('dois.')->can('manageDois', 'context')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('submissions', 'submissions')->name('submissions');
    Route::post('export', 'export')->name('export');
    Route::post('depositAll', 'depositAll')->name('depositAll');
    Route::post('{doiAction}', 'change')->name('change');
    Route::put('{doiType}/{doiItem}', 'update')->name('update');
});
