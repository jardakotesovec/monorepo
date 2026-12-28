<?php

use App\Http\Controllers\Api\BulkEmailController;
use App\Http\Controllers\Api\EmailController;
use App\Http\Controllers\Api\EmailTemplateController;
use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

// The emails that the journal sends.
Route::controller(EmailController::class)->prefix('emails')->can('create', [EmailTemplate::class, 'journal'])->name('emails.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{key}', 'show')->name('show');
});

// Their texts. A template is named by its key, because the installed texts are not records of the journal.
Route::controller(EmailTemplateController::class)->prefix('emailTemplates')->name('emailTemplates.')->group(function () {
    Route::can('viewAny', [EmailTemplate::class, 'journal'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{key}', 'show')->name('show');
    });

    Route::can('create', [EmailTemplate::class, 'journal'])->group(function () {
        Route::post('/', 'store')->name('store');
        Route::post('reset', 'reset')->name('reset');
        Route::patch('{key}', 'update')->name('update');
        Route::delete('{key}', 'destroy')->name('destroy');
    });
});

Route::controller(BulkEmailController::class)->prefix('bulkEmails')->can('sendBulkEmail', 'journal')->name('bulkEmails.')->group(function () {
    Route::post('/', 'store')->name('store');
    Route::get('recipients', 'recipients')->name('recipients');
});
