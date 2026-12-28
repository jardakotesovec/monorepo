<?php

use App\Http\Controllers\Api\Me\ReviewAssignmentController as OwnReviewController;
use App\Http\Controllers\Api\Review\AuthorResponseController;
use App\Http\Controllers\Api\Review\ReviewAssignmentController;
use App\Http\Controllers\Api\Review\ReviewController;
use App\Http\Controllers\Api\Review\ReviewerCandidateController;
use App\Http\Controllers\Api\Review\ReviewerRecommendationController;
use App\Http\Controllers\Api\Review\ReviewerSuggestionController;
use App\Http\Controllers\Api\Review\ReviewFormController;
use App\Http\Controllers\Api\Review\ReviewFormElementController;
use App\Http\Controllers\Api\Review\ReviewRoundController;
use App\Models\ReviewAssignment;
use App\Models\ReviewerRecommendation;
use App\Models\ReviewerSuggestion;
use App\Models\ReviewForm;
use App\Models\ReviewRound;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::get('me/reviewAssignmentViews', [OwnReviewController::class, 'views'])->can('viewOwn', [ReviewAssignment::class, 'journal'])->name('me.reviewAssignmentViews.index');

// For reviewers. {ownReview} is always one of the signed-in user.
Route::controller(OwnReviewController::class)->prefix('me/reviewAssignments')->can('viewOwn', [ReviewAssignment::class, 'journal'])->name('me.reviewAssignments.')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('{ownReview}', 'show')->name('show');
    Route::post('{ownReview}/accept', 'accept')->name('accept');
    Route::get('{ownReview}/declineLetter', 'declineLetter')->name('declineLetter');
    Route::post('{ownReview}/decline', 'decline')->name('decline');
    Route::patch('{ownReview}/draft', 'save')->name('draft');
    Route::post('{ownReview}/submit', 'submit')->name('submit');
});

Route::prefix('submissions/{submission}')->name('submissions.')->group(function () {
    Route::controller(ReviewRoundController::class)->prefix('reviewRounds')->name('reviewRounds.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [ReviewRound::class, 'submission'])->name('index');
        Route::get('{reviewRound}', 'show')->can('view', 'reviewRound')->name('show');
        Route::get('{reviewRound}/newAssignment', 'newAssignment')->can('manageReviews', 'reviewRound')->name('newAssignment');
    });

    Route::controller(AuthorResponseController::class)->prefix('reviewRounds/{reviewRound}/authorResponse')->name('reviewRounds.authorResponse.')->group(function () {
        Route::get('/', 'show')->can('viewAuthorResponse', 'reviewRound')->name('show');
        Route::post('/', 'store')->can('respond', 'reviewRound')->name('store');

        Route::can('manageAuthorResponse', 'reviewRound')->group(function () {
            Route::patch('{authorResponse}', 'update')->name('update');
            Route::delete('{authorResponse}', 'destroy')->name('destroy');
            Route::get('letter', 'letter')->name('letter');
            Route::post('request', 'request')->name('request');
            Route::post('{authorResponse}/confirm', 'confirm')->name('confirm');
            Route::post('{authorResponse}/revertConfirmation', 'revertConfirmation')->name('revertConfirmation');
        });
    });

    Route::controller(ReviewerCandidateController::class)->prefix('reviewerCandidates')->name('reviewerCandidates.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [ReviewAssignment::class, 'submission'])->name('index');
        Route::post('/', 'store')->can('createReviewer', [ReviewAssignment::class, 'submission'])->name('store');
        Route::get('usernameSuggestion', 'username')->can('createReviewer', [ReviewAssignment::class, 'submission'])->name('usernameSuggestion');
    });

    Route::controller(ReviewAssignmentController::class)->prefix('reviewAssignments')->name('reviewAssignments.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [ReviewAssignment::class, 'submission'])->name('index');
        Route::post('/', 'store')->can('create', [ReviewAssignment::class, 'submission'])->name('store');
        Route::get('{reviewAssignment}', 'show')->can('view', 'reviewAssignment')->name('show');

        Route::can('update', 'reviewAssignment')->group(function () {
            Route::patch('{reviewAssignment}', 'update')->name('update');
            Route::get('{reviewAssignment}/letters/{action}', 'letter')->name('letter');
            Route::post('{reviewAssignment}/unassign', 'unassign')->name('unassign');
            Route::post('{reviewAssignment}/cancel', 'cancel')->name('cancel');
            Route::post('{reviewAssignment}/reinstate', 'reinstate')->name('reinstate');
            Route::post('{reviewAssignment}/resend', 'resend')->name('resend');
            Route::post('{reviewAssignment}/remind', 'remind')->name('remind');
            Route::post('{reviewAssignment}/thank', 'thank')->name('thank');
            Route::post('{reviewAssignment}/message', 'message')->name('message');
        });
    });

    Route::controller(ReviewController::class)->group(function () {
        Route::get('reviews', 'released')->can('viewReleased', [ReviewAssignment::class, 'submission'])->name('reviews.index');

        Route::prefix('reviewAssignments/{reviewAssignment}')->name('reviewAssignments.')->group(function () {
            Route::get('review', 'show')->can('view', 'reviewAssignment')->name('review.show');
            Route::get('export', 'export')->can('view', 'reviewAssignment')->name('export');
            Route::patch('review', 'update')->can('editReview', 'reviewAssignment')->name('review.update');
            Route::post('respond', 'respond')->can('editReview', 'reviewAssignment')->name('respond');

            Route::can('update', 'reviewAssignment')->group(function () {
                Route::patch('comments/{comment}', 'updateComment')->name('comments.update');
                Route::post('view', 'markAsViewed')->name('view');
                Route::post('confirm', 'confirm')->name('confirm');
                Route::post('revertConfirmation', 'revertConfirmation')->name('revertConfirmation');
                Route::put('rating', 'rate')->name('rating');
                Route::post('orcid/deposit', 'sendToOrcid')->name('orcid.deposit');
            });
        });
    });

    Route::controller(ReviewerSuggestionController::class)->prefix('reviewerSuggestions')->name('reviewerSuggestions.')->group(function () {
        Route::get('/', 'index')->can('viewAny', [ReviewerSuggestion::class, 'submission'])->name('index');
        Route::post('/', 'store')->can('create', [ReviewerSuggestion::class, 'submission'])->name('store');
        Route::get('{reviewerSuggestion}', 'show')->can('viewAny', [ReviewerSuggestion::class, 'submission'])->name('show');
        Route::patch('{reviewerSuggestion}', 'update')->can('update', 'reviewerSuggestion')->name('update');
        Route::delete('{reviewerSuggestion}', 'destroy')->can('delete', 'reviewerSuggestion')->name('destroy');
    });
});

Route::controller(ReviewFormController::class)->prefix('reviewForms')->name('reviewForms.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [ReviewForm::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [ReviewForm::class, 'journal'])->name('store');
    Route::put('order', 'order')->can('create', [ReviewForm::class, 'journal'])->name('order');
    Route::get('{reviewForm}', 'show')->can('view', 'reviewForm')->name('show');
    Route::patch('{reviewForm}', 'update')->can('update', 'reviewForm')->name('update');
    Route::delete('{reviewForm}', 'destroy')->can('delete', 'reviewForm')->name('destroy');
    Route::post('{reviewForm}/copies', 'copy')->can('update', 'reviewForm')->name('copies.store');
});

Route::controller(ReviewFormElementController::class)->prefix('reviewForms/{reviewForm}/elements')->name('reviewForms.elements.')->group(function () {
    Route::can('view', 'reviewForm')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{element}', 'show')->name('show');
    });

    Route::can('update', 'reviewForm')->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('order', 'order')->name('order');
        Route::patch('{element}', 'update')->name('update');
        Route::delete('{element}', 'destroy')->name('destroy');
    });
});

Route::controller(ReviewerRecommendationController::class)->prefix('reviewerRecommendations')->name('reviewerRecommendations.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [ReviewerRecommendation::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [ReviewerRecommendation::class, 'journal'])->name('store');
    Route::get('{reviewerRecommendation}', 'show')->can('view', 'reviewerRecommendation')->name('show');
    Route::patch('{reviewerRecommendation}', 'update')->can('update', 'reviewerRecommendation')->name('update');
    Route::delete('{reviewerRecommendation}', 'destroy')->can('delete', 'reviewerRecommendation')->name('destroy');
});
