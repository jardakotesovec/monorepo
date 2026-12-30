<?php

use App\Http\Controllers\Api\Search\SearchController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionOfferController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Middleware\RecognizeUser;

/*
| Included by routes/api.php inside journals/{journal}, outside the part for
| signed-in users: what everybody who can visit the journal can read.
*/

Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('view', 'context')->group(function () {
    Route::get('search', [SearchController::class, 'ofJournal'])->name('search');
    Route::get('subscriptionOffer', SubscriptionOfferController::class)->name('subscriptionOffer');
});
