<?php

use App\Http\Controllers\Site\CategoryController;
use Illuminate\Support\Facades\Route;

/* Categories for readers. Included by routes/web/site.php. */

Route::controller(CategoryController::class)->prefix('{journal}/catalog')->name('category.')->group(function () {
    Route::get('category/{path}', 'show')->middleware('content')->name('show');
    // Where the images were before. The query has the id: ?type=category&id=7
    Route::get('fullSize', 'image')->name('image');
    Route::get('thumbnail', 'image')->name('thumbnail');
});
