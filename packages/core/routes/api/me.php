<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\MeController;
use Pkp\Core\Http\Controllers\Api\NotificationController;

/* Included by routes/api.php for the site and for every context: what the header of the editorial interface shows. */

Route::controller(MeController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::delete('impersonation', 'stopImpersonation')->name('impersonation.stop');
});

Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::patch('/', 'updateMany')->name('updateMany');
    Route::get('unreadCount', 'unreadCount')->name('unreadCount');
    Route::patch('{notification}', 'update')->name('update');
    Route::delete('{notification}', 'destroy')->name('destroy');
});
