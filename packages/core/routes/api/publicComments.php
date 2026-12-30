<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\PublicCommentController;
use Pkp\Core\Http\Middleware\RecognizeUser;
use Pkp\Core\Models\UserComment;

/* Included by routes/api.php outside the part for signed-in users: everybody who can visit the context can read them. */

Route::get('publicComments', [PublicCommentController::class, 'index'])
    ->middleware(['public', RecognizeUser::class, 'throttle:60,1'])->can('view', 'context')->can('read', [UserComment::class, 'context'])
    ->name('publicComments');
