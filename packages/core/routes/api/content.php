<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\AssignableEditorController;
use Pkp\Core\Http\Controllers\Api\CategoryController;
use Pkp\Core\Http\Controllers\Api\ContributorRoleController;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\ContributorRole;

/* Included by routes/api.php inside contexts/{context}. */

Route::controller(CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Category::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [Category::class, 'context'])->name('store');
    Route::get('{category}', 'show')->can('view', 'category')->name('show');
    Route::patch('{category}', 'update')->can('update', 'category')->name('update');
    Route::delete('{category}', 'destroy')->can('delete', 'category')->name('destroy');
});

Route::get('assignableEditors', AssignableEditorController::class)->can('manageSettings', 'context')->name('assignableEditors');

(require __DIR__.'/website.php')('context');

Route::controller(ContributorRoleController::class)->prefix('contributorRoles')->name('contributorRoles.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [ContributorRole::class, 'context'])->name('index');
    Route::post('/', 'store')->can('create', [ContributorRole::class, 'context'])->name('store');
    Route::patch('{contributorRole}', 'update')->can('update', 'contributorRole')->name('update');
    Route::delete('{contributorRole}', 'destroy')->can('delete', 'contributorRole')->name('destroy');
});
