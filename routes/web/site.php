<?php

use App\Http\Controllers\Site\CustomPageController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\LanguageController;
use App\Models\Journal;
use Illuminate\Support\Facades\Route;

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
    Route::get('{journal}', [HomeController::class, 'journal'])->name('journal.home');

    // Every kind of page has a file of its own in routes/web/site.
    foreach (glob(__DIR__.'/site/*.php') ?: [] as $file) {
        require $file;
    }

    Route::get('{journal}/navigationMenu/view/{navigationMenuItem}', [CustomPageController::class, 'ofItem'])->name('journal.menuItem');

    // Any other address: a page that managers wrote, or not found, but with the menus of the journal.
    Route::get('index/{path}', [CustomPageController::class, 'site'])->where('path', '.*')->fallback()->name('site.custom');
    // Not for the API, which says by itself what it does not have.
    Route::get('{journal}/{path}', [CustomPageController::class, 'journal'])->where(['journal' => '(?!api/)[^/]+', 'path' => '.*'])->fallback()->name('journal.custom');
});

Route::permanentRedirect('index/index', '/');
Route::get('{journal}/index', fn (Journal $journal) => redirect()->to(url($journal->path), 301));
Route::get('index/user/setLocale/{locale}', [LanguageController::class, 'site'])->name('site.language');
Route::get('{journal}/user/setLocale/{locale}', [LanguageController::class, 'journal'])->name('journal.language');
