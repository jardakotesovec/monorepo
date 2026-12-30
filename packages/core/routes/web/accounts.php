<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Auth\ExpiredPasswordController;
use Pkp\Core\Http\Controllers\Auth\ImpersonationController;
use Pkp\Core\Http\Controllers\Auth\InvitationController;
use Pkp\Core\Http\Controllers\Auth\PasswordResetController;
use Pkp\Core\Http\Controllers\Auth\RegistrationController;
use Pkp\Core\Http\Controllers\Auth\SessionController;

/*
| Included by routes/web.php twice: for the site (/index/login) and for every
| context (/{context}/login). Pkp\Core\Routing\Page finds the right one.
*/

Route::controller(SessionController::class)->group(function () {
    Route::get('login', 'create')->name('login');
    Route::post('login', 'store')->name('login.store');
    Route::post('logout', 'destroy')->name('logout');
    // From links that were made before signing out needed a form.
    Route::get('login/signOut', 'confirmDestroy')->name('logout.confirm');
});

Route::post('login/signOutAsUser', [ImpersonationController::class, 'destroy'])->middleware('auth')->name('impersonation.stop');

Route::controller(PasswordResetController::class)->name('password.')->group(function () {
    Route::get('login/lostPassword', 'request')->name('request');
    Route::post('login/lostPassword', 'send')->middleware('throttle:20,5')->name('email');
    Route::get('login/resetPassword/{token}', 'edit')->name('reset');
    Route::post('login/resetPassword', 'update')->middleware('throttle:20,5')->name('update');
});

Route::controller(ExpiredPasswordController::class)->name('password.')->group(function () {
    Route::get('login/changePassword', 'edit')->name('change');
    Route::post('login/changePassword', 'update')->name('replace');
});

Route::controller(RegistrationController::class)->group(function () {
    Route::get('user/register', 'create')->name('register');
    Route::post('user/register', 'store')->middleware('throttle:20,10')->name('register.store');
    Route::get('user/registered', 'done')->middleware('auth')->name('registered');
});

// Invitations that were sent before version 4 have these addresses too.
Route::controller(InvitationController::class)->prefix('invitation')->name('invitation.')->middleware('throttle:30,1')->group(function () {
    Route::get('accept', 'show')->name('accept');
    Route::post('accept', 'accept')->name('accept.store');
    Route::get('decline', 'confirmDecline')->name('decline');
    Route::post('decline', 'decline')->name('decline.store');
});
