<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\NotificationPreferenceController;

/* Included by routes/api.php inside contexts/{context}. The notifications themselves are in me.php. */

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(NotificationPreferenceController::class)->prefix('notificationPreferences')->name('notificationPreferences.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::patch('/', 'update')->name('update');
    });
});
