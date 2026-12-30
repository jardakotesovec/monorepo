<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\InvitationAnswerController;

/*
| Included by routes/api.php inside contexts/{context}, outside the part for
| signed-in users. The key in the header "Invitation-Key" is the permission.
*/

Route::controller(InvitationAnswerController::class)->prefix('invitations/{invitation}')
    ->middleware(['public', 'throttle:30,1'])->name('invitations.answer.')->group(function () {
        Route::get('answer', 'show')->name('show');
        Route::post('accept', 'accept')->name('accept');
        Route::post('decline', 'decline')->name('decline');
    });
