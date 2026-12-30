<?php

use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PreprintController;
use App\Http\Controllers\Site\PreprintFileController;
use App\Http\Controllers\Site\PreprintGalleyController;
use App\Http\Controllers\Site\PreprintListController;
use App\Http\Controllers\Site\SearchController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| Pages of the site and its servers
|--------------------------------------------------------------------------
*/

require Package::path('routes/web/notifications.php');
require Package::path('routes/web/files.php');
require Package::path('routes/web/sushi.php');
require Package::path('routes/web/interoperability.php');

$pages = ['dois', 'stats'];
require Package::path('routes/web/editorial.php');

// Pages that the site has as well as every server.
Route::prefix('index')->name('site.')->group(Package::path('routes/web/accounts.php'));
Route::prefix('{context}')->name('context.')->group(Package::path('routes/web/accounts.php'));

/*
| The pages for readers. "readers" keeps others than its people out of a server
| that is not enabled, and guests out of one that is only for signed-in
| readers. "content" is for preprints.
*/

Route::middleware(['readers', 'cache.headers:private;no_cache;etag'])->group(function () {
    Route::get('/', [HomeController::class, 'site'])->name('site.home');
    Route::get('index', [HomeController::class, 'site'])->name('site.home.language');
    Route::get('{context}', [HomeController::class, 'context'])->name('context.home');

    Route::middleware('content')->group(function () {
        Route::controller(PreprintListController::class)->group(function () {
            Route::get('{context}/preprints', 'index')->name('preprints');
            Route::get('{context}/preprints/section/{path}', 'section')->name('preprints.section');
            Route::get('{context}/preprints/category/{path}', 'category')->name('catalog.category');

            // Addresses of version 3. A category answered at both.
            Route::get('{context}/preprints/index/{number?}', 'numberedPage')->where('number', '[1-9][0-9]{0,5}');
            Route::get('{context}/catalog/category/{path}', 'movedCategory');
            foreach (['preprints', 'preprints/section/{path}'] as $list) {
                Route::get("{context}/$list/{number}", 'numberedPage')->where('number', '[1-9][0-9]{0,5}');
            }
            foreach (['preprints', 'catalog'] as $page) {
                Route::get("{context}/$page/category/{path}/{number}", 'numberedPageOfCategory')->where('number', '[1-9][0-9]{0,5}');
                Route::get("{context}/$page/{size}", 'image')->whereIn('size', ['fullSize', 'thumbnail']);
            }
        });

        // {address} is the path or the id of a preprint, {galley} that of a full text. {publication} is the id of a version.
        // The current one needs none. An address with it has to come before the same without it.
        Route::prefix('{context}/preprint')->group(function () {
            foreach (['/version/{publication}' => 'preprint.version', '' => 'preprint'] as $version => $name) {
                Route::get("view/{address}$version", [PreprintController::class, 'show'])->name($name);
                Route::get("view/{address}$version/{galley}", [PreprintGalleyController::class, 'show'])->where('galley', '[^/]+')->name("$name.galley");
                Route::get("view/{address}$version/{galley}/{file}", [PreprintFileController::class, 'moved'])->where('galley', '[^/]+');
                Route::get("download/{address}$version/{galley}/{file?}", [PreprintFileController::class, 'download'])->where('galley', '[^/]+')->name("$name.download");
                // With any name at the end, so that saving the page gives the file that name.
                Route::get("download/{address}$version/{galley}/{file}/{name}", [PreprintFileController::class, 'download'])->where('galley', '[^/]+');
            }
        });
    });

    Route::controller(SearchController::class)->group(function () {
        Route::get('index/search', 'ofSite')->middleware('custom')->name('site.search');
        Route::get('{context}/search', 'ofServer')->middleware(['custom', 'content'])->name('context.search');
    });

    require Package::path('routes/web/site.php');
});
