<?php

use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

/* Included by routes/web.php. The token in the address takes the place of signing in. */

Route::controller(UnsubscribeController::class)->prefix('{journal}')->name('notifications.')->group(function () {
    Route::get('unsubscribe', 'show')->name('unsubscribe');
    Route::post('unsubscribe', 'store');
    Route::get('notification/unsubscribe', 'legacy');
});
