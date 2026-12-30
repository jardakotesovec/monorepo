<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Site\AboutController;
use Pkp\Core\Http\Controllers\Site\InformationController;
use Pkp\Core\Http\Controllers\Site\MastheadController;
use Pkp\Core\Models\Context;

/* What a context says about itself. Included by ../site.php. */

Route::middleware('custom')->group(function () {
    Route::prefix('index/about')->name('site.about.')->controller(AboutController::class)->group(function () {
        Route::get('privacy', 'privacy')->name('privacy');
        Route::get('aboutThisPublishingSystem', 'software')->name('software');
    });

    Route::prefix('{context}/about')->name('context.about.')->group(function () {
        Route::controller(AboutController::class)->group(function () {
            Route::get('/', 'context')->name('context');
            Route::get('submissions', 'submissions')->name('submissions');
            Route::get('contact', 'contact')->name('contact');
            Route::get('privacy', 'privacy')->name('privacy');
            Route::get('aboutThisPublishingSystem', 'software')->name('software');
        });

        Route::get('editorialMasthead', [MastheadController::class, 'current'])->name('masthead');
        Route::get('editorialHistory', [MastheadController::class, 'history'])->name('history');
        // Until 3.4.
        Route::get('editorialTeam', [MastheadController::class, 'moved'])->name('team');
    });

    foreach (['information', 'information/index'] as $path) {
        Route::get("{context}/$path", fn (Context $context) => redirect()->to(url($context->path)));
    }

    Route::get('{context}/information/{page}', InformationController::class)->name('context.information');
});
