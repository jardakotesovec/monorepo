<?php

use App\Http\Controllers\Api\PaymentController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside presses/{context}. */

Route::controller(PaymentController::class)->can('manageSales', 'context')->group(function () {
    Route::get('payments', 'index')->name('payments.index');
    Route::get('payments/{completedPayment}', 'show')->name('payments.show');
    Route::get('openPayments', 'open')->name('openPayments.index');
    Route::post('openPayments/{openPayment}/confirm', 'confirm')->name('openPayments.confirm');
    Route::delete('openPayments/{openPayment}', 'destroy')->name('openPayments.destroy');
});
