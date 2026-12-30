<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Http\Controllers\PluginFileController;
use Pkp\Core\Http\Controllers\PublicFileController;
use Pkp\Core\Http\Controllers\PublicLibraryFileController;

/* Included by routes/web.php. */

// Addresses that are in texts and on other sites since version 1. No session: the answer is the same for all.
Route::get('public/{path}', PublicFileController::class)
    ->where('path', '('.ApplicationDefinition::current()->context()->directory.'|site)/.+')
    ->withoutMiddleware('web')
    ->name('publicFiles');

// The web server gives static files itself. These are in the directories of plugins.
Route::get('build/plugins/{name}/{path}', PluginFileController::class)
    ->where('path', '.+')
    ->withoutMiddleware('web')
    ->name('pluginFile');

Route::get('{context}/libraryFiles/downloadPublic/{libraryFile}', PublicLibraryFileController::class)
    ->middleware('readers')
    ->scopeBindings()
    ->name('libraryFiles.public');
