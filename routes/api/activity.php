<?php

use App\Http\Controllers\Api\SubmissionActivityController;
use App\Http\Controllers\Api\SubmissionFileNoteController;
use App\Http\Controllers\Api\SubmissionNoteController;
use App\Models\EventLogEntry;
use App\Models\Note;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::controller(SubmissionActivityController::class)
    ->prefix('submissions/{submission}/activity')
    ->can('viewAny', [EventLogEntry::class, 'submission'])
    ->name('submissions.activity.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('events/{event}/changes', 'changes')->name('changes');
        Route::get('emails/{email}', 'email')->name('email');
    });

Route::prefix('submissions/{submission}/files/{file}')->name('submissions.files.')->group(function () {
    Route::get('activity', [SubmissionActivityController::class, 'file'])->can('viewHistory', 'file')->name('activity');

    Route::controller(SubmissionFileNoteController::class)->prefix('notes')->name('notes.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [Note::class, 'file'])->name('index');
        Route::post('/', 'store')->can('create', [Note::class, 'file'])->name('store');
        Route::delete('{note}', 'destroy')->can('delete', 'note')->name('destroy');
    });
});

Route::controller(SubmissionNoteController::class)->prefix('submissions/{submission}/notes')->name('submissions.notes.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Note::class, 'submission'])->name('index');
    Route::post('/', 'store')->can('create', [Note::class, 'submission'])->name('store');
    Route::delete('{note}', 'destroy')->can('delete', 'note')->name('destroy');
});
