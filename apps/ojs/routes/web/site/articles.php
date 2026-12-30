<?php

use App\Http\Controllers\Site\ArticleCommentController;
use App\Http\Controllers\Site\ArticleController;
use App\Http\Controllers\Site\ArticleFileController;
use App\Http\Controllers\Site\ArticleGalleyController;
use Illuminate\Support\Facades\Route;

/*
 * Articles for readers. Included by routes/web/site.php.
 *
 * {address} is the path or the id of an article, {galley} that of a full text.
 * {publication} is the id of a version. The current one needs none.
 */

Route::middleware('content')->prefix('{context}/article')->name('article.')->group(function () {
    Route::get('view/{address}', [ArticleController::class, 'show'])->name('show');
    Route::get('view/{address}/version/{publication}', [ArticleController::class, 'show'])->name('version');

    // An address with /version/{publication} has to come before the same without it.
    foreach (['version/{publication}/' => 'version.', '' => ''] as $version => $name) {
        Route::get("view/{address}/$version{galley}", [ArticleGalleyController::class, 'show'])->where('galley', '[^/]+')->name("{$name}galley");
        Route::get("view/{address}/$version{galley}/{file}", [ArticleFileController::class, 'moved'])->where('galley', '[^/]+');
        Route::get("download/{address}/$version{galley}/{file?}", [ArticleFileController::class, 'download'])->where('galley', '[^/]+')->name("{$name}download");
        // With any name at the end, so that saving the page gives the file that name.
        Route::get("download/{address}/$version{galley}/{file}/{name}", [ArticleFileController::class, 'download'])->where('galley', '[^/]+');
    }

    Route::get('jats/{address}/{publication?}', [ArticleFileController::class, 'jats'])->name('jats');
    Route::post('buy/{address}', [ArticleGalleyController::class, 'buy'])->middleware('auth')->name('buy');

    // Addresses of earlier versions of the application.
    Route::get('viewFile/{address}/{galley}/{file?}', [ArticleFileController::class, 'moved'])->where('galley', '[^/]+');
    Route::get('downloadSuppFile/{address}/{oldFile}', [ArticleFileController::class, 'supplementary']);

    Route::middleware(['auth', 'throttle:10,1'])->controller(ArticleCommentController::class)->name('comments.')->group(function () {
        Route::post('comment/{address}', 'store')->name('store');
        Route::post('comment/{address}/{userComment}/report', 'report')->name('report');
        Route::delete('comment/{address}/{userComment}', 'destroy')->name('destroy');
    });
});
