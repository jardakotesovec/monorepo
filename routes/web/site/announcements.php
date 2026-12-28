<?php

use App\Http\Controllers\Site\AnnouncementController;
use Illuminate\Support\Facades\Route;

/* Announcements of a journal and of the site. Included by routes/web/site.php. */

foreach (['index' => 'site.', '{journal}' => 'journal.'] as $prefix => $name) {
    Route::controller(AnnouncementController::class)->prefix("$prefix/announcement")->name("{$name}announcement.")->group(function () {
        Route::get('{index?}', 'index')->where('index', 'index')->middleware('custom')->name('index');
        Route::get('view/{id}', 'show')->where('id', '[0-9]{1,9}')->name('show');
    });
}
