<?php

use App\Http\Controllers\Api\MastheadController;
use App\Http\Controllers\Api\PublicCommentController;
use App\Http\Controllers\Api\PublicReviewController;
use App\Http\Controllers\Api\Search\SearchController;
use App\Http\Controllers\Api\Statistics\CounterController;
use App\Http\Controllers\Api\Subscriptions\SubscriptionOfferController;
use App\Http\Middleware\RecognizeUser;
use App\Models\UserComment;
use Illuminate\Support\Facades\Route;

/*
| Included by routes/api.php inside journals/{journal}, outside the part for
| signed-in users: what everybody who can visit the journal can read.
*/

Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('view', 'journal')->group(function () {
    Route::get('masthead', [MastheadController::class, 'show'])->name('masthead');
    Route::get('masthead/history', [MastheadController::class, 'history'])->name('masthead.history');
    Route::get('publicComments', [PublicCommentController::class, 'index'])->can('read', [UserComment::class, 'journal'])->name('publicComments');
    Route::get('publicReviews/{submission}', PublicReviewController::class)->middleware('content')->name('publicReviews');
    Route::get('search', [SearchController::class, 'ofJournal'])->name('search');
    Route::get('subscriptionOffer', SubscriptionOfferController::class)->name('subscriptionOffer');
});

// COUNTER_SUSHI. Harvesters know these addresses from the standard.
Route::middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('viewCounterReports', 'journal')
    ->controller(CounterController::class)->prefix('sushi')->name('sushi.')->group(function () {
        Route::get('status', 'status')->name('status');
        Route::get('members', 'members')->name('members');
        Route::get('reports', 'reports')->name('reports');
        Route::get('reports/{reportType}', 'report')->name('report');
    });
