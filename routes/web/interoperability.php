<?php

use App\Http\Controllers\OaiController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\SetLocale;
use App\Models\Journal;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/* Included by routes/web.php. Addresses for other systems that they know from before version 4. */

Route::get('{journal}/api/v1/stats/sushi/{path}', fn (Request $request, Journal $journal, string $path) => redirect()->to(
    "/api/v2/journals/$journal->path/sushi/$path".($request->getQueryString() ? '?'.$request->getQueryString() : ''),
    308,
))->where('path', '(status|members|reports(/[a-z0-9_]+)?)')->name('sushi.old');

// Harvesters and search engines have no session, no token of a form and no language of their own.
Route::withoutMiddleware([
    EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class,
    PreventRequestForgery::class, AuthenticateSession::class, SetLocale::class,
])->group(function () {
    Route::middleware('throttle:120,1')->controller(OaiController::class)->group(function () {
        Route::match(['GET', 'POST'], 'index/oai', 'site')->name('site.oai');
        Route::match(['GET', 'POST'], '{journal}/oai', 'journal')->name('oai');
    });

    Route::middleware('cache.headers:public;max_age=3600;etag')->controller(SitemapController::class)->group(function () {
        Route::get('index/sitemap', 'site')->name('site.sitemap');
        Route::get('{journal}/sitemap', 'journal')->name('journal.sitemap');
        Route::get('{journal}/sitemap/{part}', 'part')->where('part', 'pages|[1-9][0-9]{0,5}')->name('journal.sitemap.part');
        // At the root of the server. The second is that of a journal with its own address.
        Route::get('robots.txt', 'robots')->name('site.robots');
        Route::get('{journalOrSite}/robots.txt', 'robots')->name('journal.robots');
    });
});
