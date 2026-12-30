<?php

use Funding\Http\GrantController;
use Illuminate\Support\Facades\Route;

Route::controller(GrantController::class)->group(function () {
    Route::get('grants', 'indexOfContext')->can('useEditorialTools', 'context')->name('grants.index');

    // {submission} is one of the context, {grant} one of the submission.
    Route::prefix('submissions/{submission}/grants')->name('submissions.grants.')->whereNumber('grant')->group(function () {
        Route::get('/', 'index')->can('viewDetails', 'submission')->name('index');
        Route::post('/', 'store')->can('updateFunders', 'submission')->name('store');
        Route::patch('{grant}', 'update')->can('updateFunders', 'submission')->name('update');
        Route::post('{grant}/confirm', 'confirm')->can('confirmGrants', 'submission')->name('confirm');
        Route::delete('{grant}', 'destroy')->can('updateFunders', 'submission')->name('destroy');
    });
});
