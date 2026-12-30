<?php

use App\Http\Controllers\Api\SearchController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Middleware\RecognizeUser;

/* Included by routes/api.php: what everybody can search. */

Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->group(function () {
    Route::get('search', [SearchController::class, 'ofSite'])->name('api.search');
    Route::get('servers/{context}/search', [SearchController::class, 'ofServer'])->can('view', 'context')->name('api.contexts.search');
});
