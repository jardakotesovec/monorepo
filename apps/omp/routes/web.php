<?php

use App\Http\Controllers\Site\BookController;
use App\Http\Controllers\Site\BookFileController;
use App\Http\Controllers\Site\CatalogController;
use App\Http\Controllers\Site\ChapterController;
use App\Http\Controllers\Site\CoverController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PaymentController;
use App\Http\Controllers\Site\SearchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| Pages of the site and its presses
|--------------------------------------------------------------------------
*/

require Package::path('routes/web/notifications.php');
require Package::path('routes/web/files.php');
require Package::path('routes/web/sushi.php');
require Package::path('routes/web/interoperability.php');

$pages = ['dois', 'manageCatalog', 'payments', 'reviewer', 'stats'];
require Package::path('routes/web/editorial.php');

// Pages that the site has as well as every press.
Route::prefix('index')->name('site.')->group(Package::path('routes/web/accounts.php'));
Route::prefix('{context}')->name('context.')->group(Package::path('routes/web/accounts.php'));

/*
| The pages for readers. "readers" keeps others than its people out of a press
| that is not enabled, and guests out of one that is only for signed-in
| readers. "content" is for books, which some presses publish elsewhere.
*/

Route::middleware(['readers', 'cache.headers:private;no_cache;etag'])->group(function () {
    Route::get('/', [HomeController::class, 'site'])->name('site.home');
    Route::get('index', [HomeController::class, 'site'])->name('site.home.language');
    Route::get('{context}', [HomeController::class, 'context'])->name('context.home');

    Route::prefix('{context}/catalog')->middleware('content')->name('catalog.')->group(function () {
        Route::controller(CatalogController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('index', fn (Context $context) => redirect()->to(url("$context->path/catalog"), 301));
            // An earlier address of the search
            Route::get('results', fn (Request $request, Context $context) => redirect()->to(url("$context->path/search").Str::start($request->getQueryString() ?? '', '?'), 301));
            Route::get('newReleases', 'newReleases')->name('newReleases');
            Route::get('series/{path}', 'series')->name('series');
            Route::get('category/{path}', 'category')->name('category');

            foreach (['page', 'series/{path}', 'category/{path}'] as $list) {
                Route::get("$list/{number}", 'numberedPage')->where('number', '[1-9][0-9]{0,5}');
            }
        });

        Route::get('fullSize', [CoverController::class, 'full'])->name('cover');
        Route::get('thumbnail', [CoverController::class, 'thumbnail'])->name('thumbnail');

        // {address} is the path or the id of a book, {publication} the id of a version. The current one needs none.
        foreach (['/version/{publication}', ''] as $version) {
            Route::get("book/{address}$version", [BookController::class, 'show'])->name($version === '' ? 'book' : 'version');
            Route::get("book/{address}$version/chapter/{chapter}", [ChapterController::class, 'show'])->whereNumber('chapter')->name($version === '' ? 'chapter' : 'version.chapter');
            Route::get("view/{address}$version/{format}/{file}", [BookFileController::class, 'show'])->whereNumber('file')->name($version === '' ? 'file' : 'version.file');
            Route::post("view/{address}$version/{format}/{file}", [BookFileController::class, 'buy'])->whereNumber('file')->middleware('auth')->name($version === '' ? 'buy' : 'version.buy');
            Route::get("download/{address}$version/{format}/{file}", [BookFileController::class, 'download'])->whereNumber('file')->name($version === '' ? 'download' : 'version.download');
        }
    });

    Route::prefix('{context}/payment/pay/{openPayment}')->middleware('auth')->name('payment.')->controller(PaymentController::class)->scopeBindings()->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'begin')->can('pay', 'openPayment')->name('begin');
        Route::post('announcement', 'announce')->can('pay', 'openPayment')->name('announce');
    });
    // An earlier address.
    Route::get('{context}/payment/plugin/ManualPayment/notify/{openPayment}', fn (Context $context, string $openPayment) => redirect()->route('payment.show', [$context, $openPayment]));

    Route::controller(SearchController::class)->group(function () {
        Route::get('index/search', 'ofSite')->middleware('custom')->name('site.search');
        Route::get('{context}/search', 'ofPress')->middleware(['custom', 'content'])->name('context.search');
    });

    require Package::path('routes/web/site.php');
});
