<?php

use App\Http\Controllers\Site\PaymentController;
use App\Http\Controllers\Site\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Context as Journal;

/* Subscribing and paying. Included by routes/web/site.php. */

Route::get('{context}/about/subscriptions', [SubscriptionController::class, 'offer'])->middleware('custom')->name('context.about.subscriptions');

Route::middleware('auth')->group(function () {
    Route::prefix('{context}/user')->name('subscriptions.')->controller(SubscriptionController::class)->group(function () {
        Route::get('subscriptions', 'index')->name('index');
        Route::post('subscriptions/{subscription}/payment', 'pay')->name('pay');
        Route::get('purchaseSubscription/{kind}', 'create')->whereIn('kind', ['individual', 'institutional'])->name('create');
        Route::post('purchaseSubscription/{kind}', 'store')->whereIn('kind', ['individual', 'institutional'])->middleware('throttle:20,10')->name('store');
    });

    // This address is in emails and notifications.
    Route::prefix('{context}/payment/pay/{openPayment}')->name('payment.')->controller(PaymentController::class)->scopeBindings()->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'begin')->can('pay', 'openPayment')->name('begin');
        Route::post('announcement', 'announce')->can('pay', 'openPayment')->name('announce');
    });
});

// Earlier addresses. They made payments and sent emails when they were opened.
Route::get('{context}/user/{operation}/{path?}', fn (Journal $journal) => redirect()->route('subscriptions.index', $journal))
    ->whereIn('operation', ['purchaseSubscription', 'payPurchaseSubscription', 'completePurchaseSubscription', 'payRenewSubscription', 'payMembership'])
    ->where('path', '.*');
Route::get('{context}/payment/plugin/ManualPayment/notify/{openPayment}', fn (Journal $journal, string $openPayment) => redirect()->route('payment.show', [$journal, $openPayment]));
