<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Site\AnnouncementController;

/* Announcements of a context and of the site. Included by ../site.php. */

foreach (['index' => 'site.', '{context}' => 'context.'] as $prefix => $name) {
    Route::controller(AnnouncementController::class)->prefix("$prefix/announcement")->name("{$name}announcement.")->group(function () {
        Route::get('{index?}', 'index')->where('index', 'index')->middleware('custom')->name('index');
        Route::get('view/{id}', 'show')->where('id', '[0-9]{1,9}')->name('show');
    });
}
