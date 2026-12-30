<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Http\Controllers\Api\ContextController;
use Pkp\Core\Http\Controllers\Api\ContextLanguageController;
use Pkp\Core\Http\Controllers\Api\ContextSettingsController;
use Pkp\Core\Http\Controllers\Api\CountryController;
use Pkp\Core\Http\Middleware\ConfirmedPassword;
use Pkp\Core\Http\Middleware\OwnerIsPresent;
use Pkp\Core\Models\Context;
use Pkp\Core\Rules\LocaleCode;

/*
| Included by routes/api.php with the address of all contexts, such as `journals`. The contexts themselves, their settings and languages;
| what is in them has other files.
*/

Route::controller(ContextController::class)->group(function () {
    Route::get('/', 'index')->can('viewAny', Context::class)->name('index');
    Route::get('{context}', 'show')->can('view', 'context')->name('show');

    Route::middleware([OwnerIsPresent::class, ConfirmedPassword::class])->group(function () {
        Route::post('/', 'store')->can('create', Context::class)->name('store');
        Route::put('order', 'order')->can('create', Context::class)->name('order');
        Route::patch('{context}', 'update')->can('update', 'context')->name('update');
        Route::delete('{context}', 'destroy')->can('delete', 'context')->name('destroy');
    });
});

Route::prefix('{context}')->group(function () {
    Route::get('countries', CountryController::class)->middleware('public')->name('countries');

    Route::controller(ContextSettingsController::class)->prefix('settings/{group}')->name('settings.')->group(function () {
        Route::get('/', 'show')->can('manageSettings', 'context')->name('show');
        Route::patch('/', 'update')->can('manageSettings', 'context')->name('update');
    });

    Route::controller(ContextLanguageController::class)->prefix('languages')->name('languages.')
        ->where(['locale' => LocaleCode::PATTERN])
        ->group(function () {
            Route::get('/', 'index')->can('manageSettings', 'context')->name('index');
            Route::get('available', 'available')->can('manageSettings', 'context')->name('available');
            Route::post('/', 'store')->can('manageSettings', 'context')->name('store');
            Route::patch('{locale}', 'update')->can('manageSettings', 'context')->name('update');
            Route::delete('{locale}', 'destroy')->can('manageSettings', 'context')->name('destroy');
            Route::post('{locale}/restore', 'restore')->can('update', 'context')->name('restore');
        });
});
