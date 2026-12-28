<?php

use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\Me\CredentialsController;
use App\Http\Controllers\Api\Me\ProfileController;
use App\Http\Controllers\Api\Me\RoleController;
use App\Http\Controllers\Api\Me\TokenController;
use App\Http\Controllers\Api\PeopleLookupController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\UserGroupController;
use App\Http\Controllers\Api\UserRoleController;
use App\Http\Middleware\ConfirmedPassword;
use App\Http\Middleware\OwnerIsPresent;
use App\Models\Invitation;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::controller(ProfileController::class)->prefix('profile')->name('profile.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::patch('/', 'update')->name('update');
        Route::put('image', 'storeImage')->name('image.store');
        Route::delete('image', 'destroyImage')->name('image.destroy');
        Route::delete('orcid', 'destroyOrcid')->middleware(OwnerIsPresent::class)->name('orcid.destroy');
    });

    Route::controller(RoleController::class)->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('elsewhere', 'elsewhere')->name('elsewhere');
        Route::delete('{userGroup}', 'destroy')->name('destroy');
    });

    Route::middleware(OwnerIsPresent::class)->group(function () {
        Route::controller(CredentialsController::class)->group(function () {
            Route::put('password', 'changePassword')->name('password');
            Route::post('email', 'changeEmail')->name('email.store');
            Route::delete('email', 'keepEmail')->name('email.destroy');
        });

        Route::controller(TokenController::class)->prefix('tokens')->name('tokens.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware(ConfirmedPassword::class)->name('store');
            Route::delete('legacy', 'destroyLegacyKey')->name('legacy.destroy');
            Route::delete('{accessToken}', 'destroy')->name('destroy');
        });
    });
});

Route::controller(PeopleLookupController::class)->group(function () {
    Route::get('reviewingInterests', 'reviewingInterests')->can('view', 'journal')->name('reviewingInterests');
    Route::get('users/usernameSuggestion', 'username')->can('create', [User::class, 'journal'])->name('users.usernameSuggestion');
});

// {user} is always somebody with a role in this journal, now or in the past.
Route::controller(UserController::class)->prefix('users')->name('users.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [User::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [User::class, 'journal'])->name('store');
    Route::get('{user}', 'show')->can('view', 'user')->name('show');
    Route::patch('{user}', 'update')->can('update', 'user')->name('update');
    Route::post('{user}/disable', 'disable')->can('changeStatus', 'user')->name('disable');
    Route::post('{user}/enable', 'enable')->can('changeStatus', 'user')->name('enable');
    Route::post('{user}/merge', 'merge')->can('merge', 'user')->name('merge');
    Route::post('{user}/message', 'message')->can('viewDetails', 'user')->name('message');
    // Who may be impersonated is asked in the controller, which logs a refusal.
    Route::post('{user}/impersonate', 'impersonate')->can('view', 'user')->name('impersonate');
    Route::put('{user}/editorialNotes', 'updateEditorialNotes')->can('viewEditorialNotes', 'user')->name('editorialNotes');
});

Route::controller(UserRoleController::class)->prefix('users/{user}/roles')
    ->name('users.roles.')->group(function () {
        Route::post('/', 'store')->can('manageRoles', 'user')->name('store');
        Route::delete('/', 'destroyAll')->can('manageRoles', 'user')->name('destroyAll');
        Route::patch('{membership}', 'update')->can('manageRoles', 'user')->name('update');
        Route::delete('{membership}', 'destroy')->can('manageRoles', 'user')->name('destroy');
    });

Route::controller(UserGroupController::class)->prefix('userGroups')->name('userGroups.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [UserGroup::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [UserGroup::class, 'journal'])->name('store');
    Route::get('{userGroup}', 'show')->can('view', 'userGroup')->name('show');
    Route::patch('{userGroup}', 'update')->can('update', 'userGroup')->name('update');
    Route::delete('{userGroup}', 'destroy')->can('delete', 'userGroup')->name('destroy');
});

Route::controller(InvitationController::class)->prefix('invitations')->name('invitations.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Invitation::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [Invitation::class, 'journal'])->name('store');
    Route::get('{invitation}', 'show')->can('view', 'invitation')->name('show');
    Route::post('{invitation}/cancel', 'cancel')->can('cancel', 'invitation')->name('cancel');
});
