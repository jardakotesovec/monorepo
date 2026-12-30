<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\Me\SubmissionController as OwnSubmissionController;
use Pkp\Core\Http\Controllers\Api\Publications\CitationController;
use Pkp\Core\Http\Controllers\Api\Publications\ContributorController;
use Pkp\Core\Http\Controllers\Api\Publications\ContributorOrcidController;
use Pkp\Core\Http\Controllers\Api\Publications\DataCitationController;
use Pkp\Core\Http\Controllers\Api\Publications\FunderController;
use Pkp\Core\Http\Controllers\Api\Publications\LookupController;
use Pkp\Core\Http\Controllers\Api\Publications\PartOrderController;
use Pkp\Core\Http\Controllers\Api\Publications\PublicationController;
use Pkp\Core\Http\Controllers\Api\Publications\RightsController;
use Pkp\Core\Http\Controllers\Api\Publications\RorOrganizationController;
use Pkp\Core\Http\Controllers\Api\Submissions\LetterController;
use Pkp\Core\Http\Controllers\Api\Submissions\SubmissionController;
use Pkp\Core\Http\Controllers\Api\Submissions\WizardController;
use Pkp\Core\Models\Submission;

/* Included by routes/api.php inside contexts/{context}. */

Route::controller(OwnSubmissionController::class)->prefix('me')->name('me.')->middleware('own')->group(function () {
    Route::get('submissions', 'index')->name('submissions.index');
    Route::get('submissionViews', 'views')->name('submissionViews.index');
});

Route::controller(SubmissionController::class)->group(function () {
    Route::get('submissionOptions', 'options')->can('create', [Submission::class, 'context'])->name('submissionOptions');
    Route::post('submissions', 'store')->can('create', [Submission::class, 'context'])->name('submissions.store');
});

Route::prefix('submissions/{submission}')->name('submissions.')->group(function () {
    Route::controller(SubmissionController::class)->group(function () {
        Route::get('/', 'show')->can('view', 'submission')->name('show');
        Route::patch('/', 'update')->can('update', 'submission')->name('update');
        Route::delete('/', 'destroy')->can('delete', 'submission')->name('destroy');
        Route::put('language', 'changeLanguage')->can('changeLanguage', 'submission')->name('language');
        Route::get('nextVersions', 'nextVersions')->can('createVersion', 'submission')->name('nextVersions');
    });

    // Only the own ones, whatever else the user may see of the submission.
    Route::get('letters', LetterController::class)->can('view', 'submission')->name('letters');

    Route::controller(WizardController::class)->can('submit', 'submission')->group(function () {
        Route::get('wizard', 'show')->name('wizard');
        Route::post('saveForLater', 'saveForLater')->name('saveForLater');
        Route::post('submit', 'submit')->name('submit');
    });

    Route::prefix('funders')->name('funders.')->group(function () {
        Route::controller(FunderController::class)->group(function () {
            Route::get('/', 'index')->can('viewDetails', 'submission')->name('index');
            Route::post('/', 'store')->can('updateFunders', 'submission')->name('store');
            Route::get('{funder}', 'show')->can('viewDetails', 'submission')->name('show');
            Route::patch('{funder}', 'update')->can('updateFunders', 'submission')->name('update');
            Route::delete('{funder}', 'destroy')->can('updateFunders', 'submission')->name('destroy');
        });
        Route::put('order', PartOrderController::class)->can('updateFunders', 'submission')->name('order');
    });

    Route::prefix('publications/{publication}')->name('publications.')->group(function () {
        // The other addresses of a version itself are in routes/api/versions.php of the application.
        Route::delete('/', [PublicationController::class, 'destroy'])->can('delete', 'publication')->name('destroy');

        Route::prefix('contributors')->name('contributors.')->group(function () {
            Route::controller(ContributorController::class)->group(function () {
                Route::get('/', 'index')->can('viewAuthors', 'publication')->name('index');
                Route::post('/', 'store')->can('update', 'publication')->name('store');
                Route::get('{contributor}', 'show')->can('viewAuthors', 'publication')->name('show');
                Route::patch('{contributor}', 'update')->can('update', 'publication')->name('update');
                Route::delete('{contributor}', 'destroy')->can('update', 'publication')->name('destroy');
            });
            Route::controller(ContributorOrcidController::class)->prefix('{contributor}/orcid')->name('orcid.')->group(function () {
                Route::post('request', 'ask')->can('update', 'publication')->middleware('throttle:30,1')->name('request');
                Route::post('deposit', 'deposit')->can('publish', 'publication')->name('deposit');
                Route::delete('/', 'destroy')->can('update', 'publication')->name('destroy');
            });
            Route::put('order', PartOrderController::class)->can('update', 'publication')->name('order');
        });

        Route::prefix('citations')->name('citations.')->group(function () {
            Route::controller(CitationController::class)->group(function () {
                Route::get('/', 'index')->can('view', 'publication')->name('index');
                Route::put('/', 'replace')->can('update', 'publication')->name('replace');
                Route::post('/', 'append')->can('update', 'publication')->name('append');
                Route::get('{citation}', 'show')->can('view', 'publication')->name('show');
                Route::patch('{citation}', 'update')->can('update', 'publication')->name('update');
                Route::delete('{citation}', 'destroy')->can('update', 'publication')->name('destroy');
                Route::post('reprocess', 'reprocessAll')->can('update', 'publication')->name('reprocessAll');
                Route::post('{citation}/reprocess', 'reprocess')->can('update', 'publication')->name('reprocess');
            });
            Route::put('order', PartOrderController::class)->can('update', 'publication')->name('order');
        });

        // A dataset can tell who has written the article, so not for reviewers.
        Route::prefix('dataCitations')->name('dataCitations.')->group(function () {
            Route::controller(DataCitationController::class)->group(function () {
                Route::get('/', 'index')->can('viewDetails', 'publication')->name('index');
                Route::post('/', 'store')->can('update', 'publication')->name('store');
                Route::get('{dataCitation}', 'show')->can('viewDetails', 'publication')->name('show');
                Route::patch('{dataCitation}', 'update')->can('update', 'publication')->name('update');
                Route::delete('{dataCitation}', 'destroy')->can('update', 'publication')->name('destroy');
            });
            Route::put('order', PartOrderController::class)->can('update', 'publication')->name('order');
        });
    });
});

Route::controller(LookupController::class)->can('view', 'context')->group(function () {
    Route::get('contributorOptions', 'contributorOptions')->name('contributorOptions');
    Route::get('dataCitationOptions', 'dataCitationOptions')->name('dataCitationOptions');
    Route::get('termSuggestions', 'terms')->name('termSuggestions');
});

Route::controller(RorOrganizationController::class)->prefix('rorOrganizations')->name('rorOrganizations.')->can('view', 'context')->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'store')->middleware('throttle:20,1')->name('store');
});

Route::post('rights/reset', [RightsController::class, 'reset'])->can('manageSettings', 'context')->name('rights.reset');
