<?php

use App\Http\Controllers\Site\AboutController;
use App\Http\Controllers\Site\InformationController;
use App\Http\Controllers\Site\MastheadController;
use App\Models\Journal;
use Illuminate\Support\Facades\Route;

/* What a journal says about itself. Included by routes/web/site.php. */

Route::middleware('custom')->group(function () {
    Route::prefix('index/about')->name('site.about.')->controller(AboutController::class)->group(function () {
        Route::get('privacy', 'privacy')->name('privacy');
        Route::get('aboutThisPublishingSystem', 'software')->name('software');
    });

    Route::prefix('{journal}/about')->name('journal.about.')->group(function () {
        Route::controller(AboutController::class)->group(function () {
            Route::get('/', 'journal')->name('journal');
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

    Route::get('{journal}/information', fn (Journal $journal) => redirect()->to(url($journal->path)));
    Route::get('{journal}/information/{page}', InformationController::class)->name('journal.information');
});
