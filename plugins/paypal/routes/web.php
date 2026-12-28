<?php

use Illuminate\Support\Facades\Route;
use Paypal\CaptureController;

// PayPal sends the payer here, so it cannot be a POST. It only takes the money of an order that the payer has approved.
Route::get('payment/paypal/{openPayment}', CaptureController::class)->middleware(['readers', 'auth'])->name('capture');
