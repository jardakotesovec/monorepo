<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\PublicReviewController;
use Pkp\Core\Http\Middleware\RecognizeUser;

/* Included by routes/api.php outside the part for signed-in users: everybody who can read the work can read its open reviews. */

Route::get('publicReviews/{submission}', PublicReviewController::class)
    ->middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('view', 'context')->middleware('content')
    ->name('publicReviews');
