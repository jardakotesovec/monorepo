<?php

use App\Http\Controllers\Api\Me;
use App\Http\Controllers\Api\Subscriptions\CurrencyController;
use App\Http\Controllers\Api\Subscriptions\SubscriberController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionSettingsController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionTypeController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::can('manageSubscriptions', 'context')->group(function () {
    Route::controller(SubscriptionTypeController::class)->prefix('subscriptionTypes')->name('subscriptionTypes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('order', 'order')->name('order');
        Route::get('{subscriptionType}', 'show')->name('show');
        Route::patch('{subscriptionType}', 'update')->name('update');
        Route::delete('{subscriptionType}', 'destroy')->name('destroy');
    });

    Route::get('currencies', CurrencyController::class)->name('currencies');

    Route::controller(SubscriptionController::class)->prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('{subscription}', 'show')->name('show');
        Route::patch('{subscription}', 'update')->name('update');
        Route::delete('{subscription}', 'destroy')->name('destroy');
        Route::post('{subscription}/renew', 'renew')->name('renew');
    });

    Route::get('possibleSubscribers', SubscriberController::class)->name('possibleSubscribers');

    Route::controller(SubscriptionSettingsController::class)->group(function () {
        Route::get('subscriptionPolicies', 'policies')->name('subscriptionPolicies.show');
        Route::patch('subscriptionPolicies', 'updatePolicies')->name('subscriptionPolicies.update');
        Route::get('fees', 'fees')->name('fees.show');
        Route::patch('fees', 'updateFees')->name('fees.update');
    });
});

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(Me\SubscriptionController::class)->prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->can('view', 'context')->name('store');
        Route::post('{subscription}/payment', 'pay')->can('view', 'context')->name('pay');
    });
});
