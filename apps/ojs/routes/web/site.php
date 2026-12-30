<?php

use App\Http\Controllers\Site\HomeController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Package;

/*
| The pages for readers. Included by routes/web.php.
|
| Middleware: "readers" keeps others than its people out of a journal that is
| not enabled, and guests out of one that is only for signed-in readers.
| "content" is for issues and articles, which some journals publish elsewhere.
| "custom" is for pages that journals could replace with one of their own.
*/

Route::middleware(['readers', 'cache.headers:private;no_cache;etag'])->group(function () {
    Route::get('/', [HomeController::class, 'site'])->name('site.home');
    Route::get('index', [HomeController::class, 'site'])->name('site.home.language');
    Route::get('{context}', [HomeController::class, 'context'])->name('context.home');

    // Every kind of page has a file of its own in routes/web/site, here or in the core.
    foreach (glob(__DIR__.'/site/*.php') ?: [] as $file) {
        require $file;
    }

    require Package::path('routes/web/site.php');
});
