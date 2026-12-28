<?php

use App\Http\Controllers\Api\NotificationPreferenceController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. The notifications themselves are in me.php. */

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(NotificationPreferenceController::class)->prefix('notificationPreferences')->name('notificationPreferences.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::patch('/', 'update')->name('update');
    });
});
