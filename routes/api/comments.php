<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\PublicCommentController;
use App\Models\UserComment;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. Reading them is in readers.php. */

Route::post('comments', [PublicCommentController::class, 'store'])->can('create', [UserComment::class, 'journal'])
    ->middleware('throttle:10,1')->name('comments.store');
Route::post('comments/{userComment}/reports', [PublicCommentController::class, 'report'])->can('report', 'userComment')
    ->middleware('throttle:10,1')->name('comments.report');

Route::controller(CommentController::class)->prefix('comments')->name('comments.')->group(function () {
    Route::get('/', 'index')->can('moderate', [UserComment::class, 'journal'])->name('index');
    Route::delete('{userComment}', 'destroy')->can('delete', 'userComment')->name('destroy');

    Route::prefix('{userComment}')->can('update', 'userComment')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('approve', 'approve')->name('approve');
        Route::post('hide', 'hide')->name('hide');
        Route::get('reports', 'reports')->name('reports.index');
        Route::delete('reports', 'dismissReports')->name('reports.dismissAll');
        Route::delete('reports/{report}', 'dismissReport')->name('reports.dismiss');
    });
});
