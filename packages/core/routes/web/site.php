<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Site\CustomPageController;
use Pkp\Core\Http\Controllers\Site\LanguageController;
use Pkp\Core\Models\Context;

/*
| Pages for readers that every application has: what a context says about
| itself, announcements, and those that managers wrote. Included by the
| application last, because these can have any address that is left.
*/

foreach (glob(__DIR__.'/site/*.php') ?: [] as $file) {
    require $file;
}

// Also for guests of a context that is only for signed-in readers.
Route::withoutMiddleware(['readers', 'cache.headers:private;no_cache;etag'])->group(function () {
    Route::permanentRedirect('index/index', '/');
    Route::get('{context}/index', fn (Context $context) => redirect()->to(url($context->path), 301));
    Route::get('index/user/setLocale/{locale}', [LanguageController::class, 'site'])->name('site.language');
    Route::get('{context}/user/setLocale/{locale}', [LanguageController::class, 'context'])->name('context.language');
});

Route::get('{context}/navigationMenu/view/{navigationMenuItem}', [CustomPageController::class, 'ofItem'])->name('context.menuItem');

// Any other address: a page that managers wrote, or not found, but with the menus of the context.
Route::get('index/{path}', [CustomPageController::class, 'site'])->where('path', '.*')->fallback()->name('site.custom');
// Not for the API, which says by itself what it does not have.
Route::get('{context}/{path}', [CustomPageController::class, 'context'])->where(['context' => '(?!api/)[^/]+', 'path' => '.*'])->fallback()->name('context.custom');
