<?php

use App\Http\Controllers\Site\CategoryController;
use Illuminate\Support\Facades\Route;

/* Categories for readers. Included by routes/web/site.php. */

Route::controller(CategoryController::class)->prefix('{context}/catalog')->name('catalog.')->group(function () {
    Route::get('category/{path}', 'show')->middleware('content')->name('category');
    // Where the images were before. The query has the id: ?type=category&id=7
    Route::get('fullSize', 'image')->name('image');
    Route::get('thumbnail', 'image')->name('thumbnail');
});
