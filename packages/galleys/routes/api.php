<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\Publications\PartOrderController;
use Pkp\Galleys\GalleyController;

/* Included by routes/api.php of an application, inside its contexts. */

Route::prefix('submissions/{submission}/publications/{publication}/galleys')->name('submissions.publications.galleys.')->group(function () {
    Route::controller(GalleyController::class)->group(function () {
        Route::get('/', 'index')->can('viewDetails', 'publication')->name('index');
        Route::post('/', 'store')->can('manageGalleys', 'publication')->name('store');
        Route::get('{galley}', 'show')->can('viewDetails', 'publication')->name('show');
        Route::patch('{galley}', 'update')->can('manageGalleys', 'publication')->name('update');
        Route::delete('{galley}', 'destroy')->can('manageGalleys', 'publication')->name('destroy');
    });
    Route::put('order', PartOrderController::class)->can('manageGalleys', 'publication')->name('order');
});
