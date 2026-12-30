<?php

use App\Http\Controllers\Api\Me;
use App\Http\Controllers\Api\Payments\PaymentController;
use App\Http\Controllers\Api\Payments\PublicationFeeController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::controller(PaymentController::class)->can('manageSubscriptions', 'context')->group(function () {
    Route::get('payments', 'index')->name('payments.index');
    Route::get('payments/{completedPayment}', 'show')->name('payments.show');
    Route::get('openPayments', 'open')->name('openPayments.index');
    Route::post('openPayments/{openPayment}/confirm', 'confirm')->can('manage', 'openPayment')->name('openPayments.confirm');
    Route::delete('openPayments/{openPayment}', 'destroy')->can('manage', 'openPayment')->name('openPayments.destroy');
});

Route::controller(PublicationFeeController::class)->prefix('submissions/{submission}/publicationFee')->name('submissions.publicationFee.')
    ->can('managePublicationFee', 'submission')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::post('request', 'request')->name('request');
    });

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(Me\PaymentController::class)->prefix('openPayments')->name('openPayments.')->group(function () {
        Route::post('/', 'store')->can('view', 'context')->name('store');
        Route::get('{openPayment}', 'show')->can('pay', 'openPayment')->name('show');
        Route::post('{openPayment}/begin', 'begin')->can('pay', 'openPayment')->name('begin');
        Route::post('{openPayment}/announce', 'announce')->can('pay', 'openPayment')->name('announce');
    });
});
