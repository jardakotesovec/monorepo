<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Site\InstallController;

/* Without the group `web`: before the installation there are neither settings nor sessions. Where version 3 had it, so no context can have this address. */

Route::get('index/install', [InstallController::class, 'show'])->name('install');
Route::post('index/install', [InstallController::class, 'store'])->name('install.store');
