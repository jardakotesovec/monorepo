<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\MastheadController;
use Pkp\Core\Http\Middleware\RecognizeUser;

/* Included by routes/api.php outside the part for signed-in users: everybody who can visit the context can read it. */

Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('view', 'context')->group(function () {
    Route::get('masthead', [MastheadController::class, 'show'])->name('masthead');
    Route::get('masthead/history', [MastheadController::class, 'history'])->name('masthead.history');
});
