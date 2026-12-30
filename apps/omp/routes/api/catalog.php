<?php

use App\Http\Controllers\Api\CatalogController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside presses/{context}. The books that are online, and which of them stand first. */

Route::controller(CatalogController::class)->prefix('catalog')->name('catalog.')->can('manageCatalog', 'context')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::put('order', 'order')->name('order');
    Route::patch('{submission}', 'update')->name('update');
});
