<?php

use App\Http\Controllers\Api\PasswordConfirmationController;
use App\Http\Controllers\Api\Search\SearchController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Middleware\ConfirmedPassword;
use App\Http\Middleware\OwnerIsPresent;
use App\Http\Middleware\RecognizeUser;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v2
|--------------------------------------------------------------------------
|
| Every route says who may use it: with ->can(), or with the middleware
| "public" when no permission is needed. RouteAuthorizationTest fails for a
| route that says neither. The areas have a file each in routes/api.
|
*/

Route::middleware('auth:sanctum,legacy-token')->group(function () {
    Route::post('passwordConfirmation', PasswordConfirmationController::class)
        ->middleware(['own', OwnerIsPresent::class, 'throttle:10,1'])
        ->name('api.passwordConfirmation');

    require __DIR__.'/api/site.php';

    // Named by a parameter, so that the controllers get the site where they get a journal otherwise.
    Route::prefix('{site}/me')->where(['site' => 'site'])->name('api.site.me.')->middleware('own')->group(__DIR__.'/api/me.php');
    Route::prefix('{site}')->where(['site' => 'site'])->name('api.site.')
        ->middleware([OwnerIsPresent::class, ConfirmedPassword::class])
        ->group(fn () => (require __DIR__.'/api/website.php')('site'));

    require __DIR__.'/api/journals.php';

    Route::prefix('journals/{journal}')->scopeBindings()->name('api.journals.')->group(function () {
        Route::prefix('me')->name('me.')->middleware('own')->group(__DIR__.'/api/me.php');

        Route::controller(UploadController::class)->prefix('uploads')->name('uploads.')->middleware('own')->group(function () {
            Route::post('/', 'store')->middleware('throttle:120,1')->name('store');
            Route::delete('{upload}', 'destroy')->name('destroy');
        });

        require __DIR__.'/api/content.php';
        require __DIR__.'/api/comments.php';
        require __DIR__.'/api/issues.php';
        require __DIR__.'/api/publications.php';
        require __DIR__.'/api/mail.php';
        require __DIR__.'/api/activity.php';
        require __DIR__.'/api/files.php';
        require __DIR__.'/api/notifications.php';
        require __DIR__.'/api/accounts.php';
        require __DIR__.'/api/workflow.php';
        require __DIR__.'/api/review.php';
        require __DIR__.'/api/business.php';
        require __DIR__.'/api/importExport.php';
    });
});

// The rest of accounts.php needs somebody who is signed in. Who is invited may have no account.
Route::prefix('journals/{journal}')->scopeBindings()->name('api.journals.')->group(__DIR__.'/api/invitations.php');

// Open to everybody who can visit the journal.
Route::prefix('journals/{journal}')->scopeBindings()->name('api.journals.')->group(__DIR__.'/api/readers.php');
Route::get('search', [SearchController::class, 'ofSite'])->middleware(['public', RecognizeUser::class, 'throttle:60,1'])->name('api.search');
