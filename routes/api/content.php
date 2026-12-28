<?php

use App\Http\Controllers\Api\AssignableEditorController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ContributorRoleController;
use App\Http\Controllers\Api\InstitutionController;
use App\Http\Controllers\Api\SectionController;
use App\Models\Category;
use App\Models\ContributorRole;
use App\Models\Institution;
use App\Models\Section;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php inside journals/{journal}. */

Route::controller(CategoryController::class)->prefix('categories')->name('categories.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Category::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [Category::class, 'journal'])->name('store');
    Route::get('{category}', 'show')->can('view', 'category')->name('show');
    Route::patch('{category}', 'update')->can('update', 'category')->name('update');
    Route::delete('{category}', 'destroy')->can('delete', 'category')->name('destroy');
});

Route::controller(SectionController::class)->prefix('sections')->name('sections.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Section::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [Section::class, 'journal'])->name('store');
    Route::put('order', 'order')->can('manageSettings', 'journal')->name('order');
    Route::get('{section}', 'show')->can('view', 'section')->name('show');
    Route::patch('{section}', 'update')->can('update', 'section')->name('update');
    Route::delete('{section}', 'destroy')->can('delete', 'section')->name('destroy');
});

Route::get('assignableEditors', AssignableEditorController::class)->can('manageSettings', 'journal')->name('assignableEditors');

(require __DIR__.'/website.php')('journal');

Route::controller(InstitutionController::class)->prefix('institutions')->name('institutions.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [Institution::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [Institution::class, 'journal'])->name('store');
    Route::get('{institution}', 'show')->can('view', 'institution')->name('show');
    Route::patch('{institution}', 'update')->can('update', 'institution')->name('update');
    Route::delete('{institution}', 'destroy')->can('delete', 'institution')->name('destroy');
});

Route::controller(ContributorRoleController::class)->prefix('contributorRoles')->name('contributorRoles.')->group(function () {
    Route::get('/', 'index')->can('viewAny', [ContributorRole::class, 'journal'])->name('index');
    Route::post('/', 'store')->can('create', [ContributorRole::class, 'journal'])->name('store');
    Route::patch('{contributorRole}', 'update')->can('update', 'contributorRole')->name('update');
    Route::delete('{contributorRole}', 'destroy')->can('delete', 'contributorRole')->name('destroy');
});
