<?php

use CitationStyles\CitationController;
use Illuminate\Support\Facades\Route;

// The addresses are in links and scripts of other sites, so they keep the name that the plugin had first.
Route::middleware(['readers', 'content'])->controller(CitationController::class)->prefix('citationstylelanguage')->group(function () {
    Route::get('get/{style}', 'show')->name('show');
    Route::get('download/{format}', 'download')->name('download');
});
