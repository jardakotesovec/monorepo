<?php

use App\Http\Controllers\Site\IssueController;
use App\Http\Controllers\Site\IssueGalleyController;
use App\Http\Controllers\Site\MovedController;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Models\Context as Journal;

/* Issues for readers. Included by routes/web/site.php. */

Route::middleware(['custom', 'content'])->prefix('{context}/issue')->name('issue.')->controller(IssueController::class)->group(function () {
    Route::get('/', 'current')->name('index');
    Route::get('current', 'current')->name('current');
    Route::get('archive/{page?}', 'archive')->where('page', '[1-9][0-9]{0,5}')->name('archive');
});

Route::middleware('content')->prefix('{context}/issue')->name('issue.')->group(function () {
    Route::get('view/{address}', [IssueController::class, 'show'])->name('show');

    // Of version 2, where an issue had a page for its cover and one for its contents.
    Route::get('view/{address}/showToc', [MovedController::class, 'issue']);

    Route::controller(IssueGalleyController::class)->group(function () {
        Route::get('view/{address}/{galley}', 'show')->where('galley', '[^/]+')->name('galley');
        Route::get('download/{address}/{galley}', 'download')->where('galley', '[^/]+')->name('galley.download');
        Route::post('buy/{address}', 'buy')->middleware('auth')->name('buy');
    });
});

Route::get('{context}/issue/index', fn (Journal $journal) => redirect()->to(url("$journal->path/issue/current"), 301));
