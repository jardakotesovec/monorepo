<?php

use App\Http\Controllers\Api\IssueContentsController;
use App\Http\Controllers\Api\IssueController;
use App\Http\Controllers\Api\IssueDoiController;
use App\Http\Controllers\Api\IssueGalleyController;
use App\Models\Issue;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::prefix('issues')->name('issues.')->group(function () {
    Route::controller(IssueController::class)->group(function () {
        Route::get('/', 'index')->can('viewAny', [Issue::class, 'context'])->name('index');
        Route::post('/', 'store')->can('create', [Issue::class, 'context'])->name('store');
        Route::put('order', 'order')->can('manageIssues', 'context')->name('order');
        Route::delete('order', 'resetOrder')->can('manageIssues', 'context')->name('order.reset');
        Route::get('{issue}', 'show')->can('view', 'issue')->name('show');
        Route::patch('{issue}', 'update')->can('update', 'issue')->name('update');
        Route::delete('{issue}', 'destroy')->can('delete', 'issue')->name('destroy');
        Route::post('{issue}/publish', 'publish')->can('update', 'issue')->name('publish');
        Route::post('{issue}/unpublish', 'unpublish')->can('update', 'issue')->name('unpublish');
        Route::post('{issue}/makeCurrent', 'makeCurrent')->can('update', 'issue')->name('makeCurrent');
    });

    Route::controller(IssueContentsController::class)->prefix('{issue}')->group(function () {
        Route::get('contents', 'show')->can('view', 'issue')->name('contents.show');
        Route::put('contents', 'update')->can('update', 'issue')->name('contents.update');
        Route::delete('contents/sectionOrder', 'resetSections')->can('update', 'issue')->name('contents.resetSections');
        Route::patch('articles/{submission}', 'updateArticle')->can('update', 'issue')->name('articles.update');
        Route::delete('articles/{submission}', 'destroyArticle')->can('update', 'issue')->name('articles.destroy');
    });

    // The file behind a galley can cost something, so this is for editors. Readers get it on the website.
    Route::controller(IssueGalleyController::class)->prefix('{issue}/galleys')->name('galleys.')->can('update', 'issue')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('order', 'order')->name('order');
        Route::get('{galley}', 'show')->name('show');
        Route::patch('{galley}', 'update')->name('update');
        Route::delete('{galley}', 'destroy')->name('destroy');
        Route::get('{galley}/content', 'content')->name('content');
    });
});

// Beside the routes of the core with these names.
Route::controller(IssueDoiController::class)->group(function () {
    Route::get('dois/issues', 'index')->can('manageDois', 'context')->name('dois.issues');
    Route::delete('identifiers/{identifier}/articlesOf/{issue}', 'clearIdentifiers')->can('update', 'issue')->name('identifiers.clearIssue');
});
