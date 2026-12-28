<?php

use App\Http\Controllers\PluginFileController;
use App\Http\Controllers\PublicFileController;
use App\Http\Controllers\PublicLibraryFileController;
use Illuminate\Support\Facades\Route;

/* Included by routes/web.php. */

// Addresses that are in texts and on other sites since version 1. No session: the answer is the same for all.
Route::get('public/{path}', PublicFileController::class)
    ->where('path', '(journals|site)/.+')
    ->withoutMiddleware('web')
    ->name('publicFiles');

// The web server gives static files itself. These are in the directories of plugins.
Route::get('build/plugins/{name}/{path}', PluginFileController::class)
    ->where('path', '.+')
    ->withoutMiddleware('web')
    ->name('pluginFile');

Route::get('{journal}/libraryFiles/downloadPublic/{libraryFile}', PublicLibraryFileController::class)
    ->middleware('readers')
    ->scopeBindings()
    ->name('libraryFiles.public');
