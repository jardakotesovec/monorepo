<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\PasswordConfirmationController;
use Pkp\Core\Http\Controllers\Api\UploadController;
use Pkp\Core\Http\Middleware\ConfirmedPassword;
use Pkp\Core\Http\Middleware\OwnerIsPresent;
use Pkp\Core\Models\Site;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| API v2
|--------------------------------------------------------------------------
|
| Every route says who may use it: with ->can(), or with the middleware
| "public" when no permission is needed. Most of them are in the core
| (packages/core/routes/api); those of a press alone are in routes/api.
|
*/

Route::middleware('auth:sanctum,legacy-token')->group(function () {
    Route::post('passwordConfirmation', PasswordConfirmationController::class)
        ->middleware(['own', OwnerIsPresent::class, 'throttle:10,1'])
        ->name('api.passwordConfirmation');

    // Named by a parameter, so that the controllers get the site where they get a press otherwise.
    Route::prefix('{site}/me')->where(['site' => 'site'])->name('api.site.me.')->middleware('own')->group(Package::path('routes/api/me.php'));

    // News, highlights, menus, themes and plugins of the site.
    Route::prefix('{site}')->where(['site' => 'site'])->name('api.site.')->middleware([OwnerIsPresent::class, ConfirmedPassword::class])
        ->group(fn () => (require Package::path('routes/api/website.php'))('site'));

    Route::prefix('site')->name('api.site.')->middleware([OwnerIsPresent::class, ConfirmedPassword::class])->can('manage', Site::class)
        ->group(Package::path('routes/api/site.php'));

    Route::prefix('presses')->name('api.contexts.')->group(Package::path('routes/api/contexts.php'));

    Route::prefix('presses/{context}')->scopeBindings()->name('api.contexts.')->group(function () {
        Route::prefix('me')->name('me.')->middleware('own')->group(Package::path('routes/api/me.php'));

        Route::controller(UploadController::class)->prefix('uploads')->name('uploads.')->middleware('own')->group(function () {
            Route::post('/', 'store')->middleware('throttle:120,1')->name('store');
            Route::delete('{upload}', 'destroy')->name('destroy');
        });

        foreach (['comments', 'content', 'institutions', 'publications', 'mail', 'activity', 'files', 'notifications', 'accounts', 'workflow', 'review', 'importExport', 'statistics', 'dois', 'identifiers'] as $area) {
            require Package::path("routes/api/$area.php");
        }

        require base_path('vendor/pkp/review-export/routes/api.php');
        require __DIR__.'/api/catalog.php';
        require __DIR__.'/api/series.php';
        require __DIR__.'/api/versions.php';
        require __DIR__.'/api/books.php';
        require __DIR__.'/api/payments.php';
    });
});

// The rest of accounts.php needs somebody who is signed in. Who is invited may have no account.
Route::prefix('presses/{context}')->scopeBindings()->name('api.contexts.')->group(Package::path('routes/api/invitations.php'));

// Open to everybody who can visit the press.
Route::prefix('presses/{context}')->scopeBindings()->name('api.contexts.')->group(function () {
    foreach (['masthead', 'publicComments', 'publicReviews', 'sushi'] as $area) {
        require Package::path("routes/api/$area.php");
    }
});

require __DIR__.'/api/search.php';
