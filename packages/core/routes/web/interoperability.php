<?php

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Pkp\Core\Http\Controllers\OaiController;
use Pkp\Core\Http\Controllers\SitemapController;
use Pkp\Core\Http\Middleware\AuthenticateSession;
use Pkp\Core\Http\Middleware\SetLocale;

/* Included by the routes/web.php of an application. Addresses for other systems that they know from before version 4. */

// Harvesters and search engines have no session, no token of a form and no language of their own.
Route::withoutMiddleware([
    EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class,
    PreventRequestForgery::class, AuthenticateSession::class, SetLocale::class,
])->group(function () {
    Route::middleware('throttle:120,1')->controller(OaiController::class)->group(function () {
        Route::match(['GET', 'POST'], 'index/oai', 'site')->name('site.oai');
        Route::match(['GET', 'POST'], '{context}/oai', 'context')->name('oai');
    });
    // At the root of the server. The second is that of a context with its own address, also for robots.txt below.
    Route::middleware('cache.headers:public;max_age=86400;etag')->controller(OaiController::class)->group(function () {
        Route::get('oai2.xsl', 'style')->name('site.oai.style');
        Route::get('{contextOrSite}/oai2.xsl', 'style')->name('context.oai.style');
    });

    Route::middleware('cache.headers:public;max_age=3600;etag')->controller(SitemapController::class)->group(function () {
        Route::get('index/sitemap', 'site')->name('site.sitemap');
        Route::get('{context}/sitemap', 'context')->name('context.sitemap');
        Route::get('{context}/sitemap/{part}', 'part')->where('part', 'pages|[1-9][0-9]{0,5}')->name('context.sitemap.part');
        Route::get('robots.txt', 'robots')->name('site.robots');
        Route::get('{contextOrSite}/robots.txt', 'robots')->name('context.robots');
    });
});
