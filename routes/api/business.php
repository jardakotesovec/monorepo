<?php

use App\Http\Controllers\Api\DoiController;
use App\Http\Controllers\Api\IdentifierController;
use App\Http\Controllers\Api\Me;
use App\Http\Controllers\Api\Payments\PaymentController;
use App\Http\Controllers\Api\Payments\PublicationFeeController;
use App\Http\Controllers\Api\Statistics\IssueStatisticsController;
use App\Http\Controllers\Api\Statistics\JournalStatisticsController;
use App\Http\Controllers\Api\Statistics\PublicationStatisticsController;
use App\Http\Controllers\Api\Statistics\ReportController;
use App\Http\Controllers\Api\Subscriptions\CurrencyController;
use App\Http\Controllers\Api\Subscriptions\SubscriberController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionSettingsController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionTypeController;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::controller(DoiController::class)->prefix('dois')->name('dois.')->can('manageDois', 'journal')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('submissions', 'submissions')->name('submissions');
    Route::get('issues', 'issues')->name('issues');
    Route::post('export', 'export')->name('export');
    Route::post('depositAll', 'depositAll')->name('depositAll');
    Route::post('{doiAction}', 'change')->name('change');
    Route::put('{doiType}/{doiItem}', 'update')->name('update');
});

// Other identifiers than the DOI

Route::controller(IdentifierController::class)->prefix('identifiers')->name('identifiers.')->group(function () {
    Route::can('view', 'journal')->group(function () {
        // Who may see and change an item depends on what it is, so the controller asks.
        Route::get('/', 'index')->name('index');
        Route::get('{identifiedKind}/{identifiedItem}', 'show')->name('show');
        Route::put('{identifiedKind}/{identifiedItem}/{identifier}', 'update')->name('update');
        Route::post('{identifiedKind}/{identifiedItem}/{identifier}/assign', 'assign')->name('assign');
        Route::post('{identifier}/complete', 'complete')->name('complete');
    });
    Route::delete('{identifier}', 'clear')->can('manageSettings', 'journal')->name('clear');
    Route::delete('{identifier}/articlesOf/{issue}', 'clearIssue')->can('update', 'issue')->name('clearIssue');
});

// Subscriptions and payments

Route::can('manageSubscriptions', 'journal')->group(function () {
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

    Route::controller(PaymentController::class)->group(function () {
        Route::get('payments', 'index')->name('payments.index');
        Route::get('payments/{completedPayment}', 'show')->name('payments.show');
        Route::get('openPayments', 'open')->name('openPayments.index');
        Route::post('openPayments/{openPayment}/confirm', 'confirm')->can('manage', 'openPayment')->name('openPayments.confirm');
        Route::delete('openPayments/{openPayment}', 'destroy')->can('manage', 'openPayment')->name('openPayments.destroy');
    });
});

Route::controller(PublicationFeeController::class)->prefix('submissions/{submission}/publicationFee')->name('submissions.publicationFee.')
    ->can('managePublicationFee', 'submission')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::post('request', 'request')->name('request');
    });

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(Me\SubscriptionController::class)->prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->can('view', 'journal')->name('store');
        Route::post('{subscription}/payment', 'pay')->can('view', 'journal')->name('pay');
    });

    Route::controller(Me\PaymentController::class)->prefix('openPayments')->name('openPayments.')->group(function () {
        Route::post('/', 'store')->can('view', 'journal')->name('store');
        Route::get('{openPayment}', 'show')->can('pay', 'openPayment')->name('show');
        Route::post('{openPayment}/begin', 'begin')->can('pay', 'openPayment')->name('begin');
        Route::post('{openPayment}/announce', 'announce')->can('pay', 'openPayment')->name('announce');
    });
});

// Statistics

Route::prefix('statistics')->name('statistics.')->can('viewStatistics', 'journal')->group(function () {
    Route::controller(PublicationStatisticsController::class)->prefix('publications')->name('publications.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('timeline', 'timeline')->name('timeline');
        Route::get('files', 'files')->name('files');
        Route::get('countries', 'countries')->name('countries');
        Route::get('regions', 'regions')->name('regions');
        Route::get('cities', 'cities')->name('cities');
    });

    Route::controller(IssueStatisticsController::class)->prefix('issues')->name('issues.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('timeline', 'timeline')->name('timeline');
    });

    Route::controller(JournalStatisticsController::class)->group(function () {
        Route::get('journal', 'views')->name('journal');
        Route::get('journal/timeline', 'timeline')->name('journal.timeline');
        Route::get('editorial', 'editorial')->name('editorial');
        Route::get('users', 'users')->name('users');
        Route::get('counter', 'counter')->can('viewCounterReports', 'journal')->name('counter');
    });
});

// Who manages subscriptions has a report without seeing the other statistics.
Route::controller(ReportController::class)->prefix('statistics/reports')->name('statistics.reports.')->group(function () {
    Route::get('/', 'index')->can('viewReports', 'journal')->name('index');
    Route::get('{statisticsReport}', 'show')->can('viewReport', ['journal', 'statisticsReport'])->name('show');
});
