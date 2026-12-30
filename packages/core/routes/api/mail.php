<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\BulkEmailController;
use Pkp\Core\Http\Controllers\Api\EmailController;
use Pkp\Core\Http\Controllers\Api\EmailTemplateController;
use Pkp\Core\Models\EmailTemplate;

/* Included by routes/api.php inside contexts/{context}. */

// The emails that the context sends.
Route::controller(EmailController::class)->prefix('emails')->can('create', [EmailTemplate::class, 'context'])->name('emails.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{key}', 'show')->name('show');
});

// Their texts. A template is named by its key, because the installed texts are not records of the context.
Route::controller(EmailTemplateController::class)->prefix('emailTemplates')->name('emailTemplates.')->group(function () {
    Route::can('viewAny', [EmailTemplate::class, 'context'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{key}', 'show')->name('show');
    });

    Route::can('create', [EmailTemplate::class, 'context'])->group(function () {
        Route::post('/', 'store')->name('store');
        Route::post('reset', 'reset')->name('reset');
        Route::patch('{key}', 'update')->name('update');
        Route::delete('{key}', 'destroy')->name('destroy');
    });
});

Route::controller(BulkEmailController::class)->prefix('bulkEmails')->can('sendBulkEmail', 'context')->name('bulkEmails.')->group(function () {
    Route::post('/', 'store')->name('store');
    Route::get('recipients', 'recipients')->name('recipients');
});
