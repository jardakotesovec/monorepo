<?php

use App\Http\Controllers\Api\Search\SearchController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\PasswordConfirmationController;
use Pkp\Core\Http\Controllers\Api\UploadController;
use Pkp\Core\Http\Middleware\ConfirmedPassword;
use Pkp\Core\Http\Middleware\OwnerIsPresent;
use Pkp\Core\Http\Middleware\RecognizeUser;
use Pkp\Core\Models\Site;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| API v2
|--------------------------------------------------------------------------
|
| Every route says who may use it: with ->can(), or with the middleware
| "public" when no permission is needed. ApplicationTest fails for a route
| that says neither. The areas have a file each in routes/api.
|
*/

Route::middleware('auth:sanctum,legacy-token')->group(function () {
    Route::post('passwordConfirmation', PasswordConfirmationController::class)
        ->middleware(['own', OwnerIsPresent::class, 'throttle:10,1'])
        ->name('api.passwordConfirmation');

    Route::prefix('site')->name('api.site.')->middleware([OwnerIsPresent::class, ConfirmedPassword::class])->can('manage', Site::class)->group(function () {
        require Package::path('routes/api/site.php');
    });

    // Named by a parameter, so that the controllers get the site where they get a journal otherwise.
    Route::prefix('{site}/me')->where(['site' => 'site'])->name('api.site.me.')->middleware('own')->group(Package::path('routes/api/me.php'));
    Route::prefix('{site}')->where(['site' => 'site'])->name('api.site.')
        ->middleware([OwnerIsPresent::class, ConfirmedPassword::class])
        ->group(fn () => (require Package::path('routes/api/website.php'))('site'));

    Route::prefix('journals')->name('api.contexts.')->group(Package::path('routes/api/contexts.php'));

    Route::prefix('journals/{context}')->scopeBindings()->name('api.contexts.')->group(function () {
        Route::prefix('me')->name('me.')->middleware('own')->group(Package::path('routes/api/me.php'));

        Route::controller(UploadController::class)->prefix('uploads')->name('uploads.')->middleware('own')->group(function () {
            Route::post('/', 'store')->middleware('throttle:120,1')->name('store');
            Route::delete('{upload}', 'destroy')->name('destroy');
        });

        require Package::path('routes/api/content.php');
        require Package::path('routes/api/comments.php');
        require Package::path('routes/api/institutions.php');
        require __DIR__.'/api/versions.php';
        require __DIR__.'/api/issues.php';
        require __DIR__.'/api/articles.php';
        require base_path('vendor/pkp/galleys/routes/api.php');
        require base_path('vendor/pkp/review-export/routes/api.php');
        require __DIR__.'/api/sections.php';
        require Package::path('routes/api/publications.php');
        require Package::path('routes/api/mail.php');
        require Package::path('routes/api/activity.php');
        require Package::path('routes/api/files.php');
        require Package::path('routes/api/notifications.php');
        require Package::path('routes/api/accounts.php');
        require Package::path('routes/api/workflow.php');
        require Package::path('routes/api/review.php');
        require Package::path('routes/api/importExport.php');
        require Package::path('routes/api/dois.php');
        require Package::path('routes/api/identifiers.php');
        require __DIR__.'/api/subscriptions.php';
        require __DIR__.'/api/payments.php';
        require Package::path('routes/api/statistics.php');
        require __DIR__.'/api/statistics.php';
    });
});

// The rest of accounts.php needs somebody who is signed in. Who is invited may have no account.
Route::prefix('journals/{context}')->scopeBindings()->name('api.contexts.')->group(Package::path('routes/api/invitations.php'));

// Open to everybody who can visit the journal.
Route::prefix('journals/{context}')->scopeBindings()->name('api.contexts.')->group(__DIR__.'/api/readers.php');
Route::get('search', [SearchController::class, 'ofSite'])->middleware(['public', RecognizeUser::class, 'throttle:60,1'])->name('api.search');
Route::prefix('journals/{context}')->scopeBindings()->name('api.contexts.')->group(function () {
    foreach (['masthead', 'publicComments', 'publicReviews', 'sushi'] as $area) {
        require Package::path("routes/api/$area.php");
    }
});
