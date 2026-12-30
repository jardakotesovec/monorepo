<?php

use App\Http\Controllers\Site\SearchController;
use Illuminate\Support\Facades\Route;

/* The search in articles. Included by routes/web/site.php. */

Route::controller(SearchController::class)->group(function () {
    Route::get('index/search', 'ofSite')->middleware('custom')->name('site.search');
    Route::get('{context}/search', 'ofJournal')->middleware(['custom', 'content'])->name('context.search');
});
