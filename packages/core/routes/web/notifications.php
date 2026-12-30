<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\UnsubscribeController;

/* Included by routes/web.php. The token in the address takes the place of signing in. */

Route::controller(UnsubscribeController::class)->prefix('{context}')->name('notifications.')->group(function () {
    Route::get('unsubscribe', 'show')->name('unsubscribe');
    Route::post('unsubscribe', 'store');
    Route::get('notification/unsubscribe', 'legacy');
});
