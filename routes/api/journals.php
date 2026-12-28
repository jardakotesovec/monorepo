<?php

use App\Http\Controllers\Api\CountryController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\JournalLanguageController;
use App\Http\Controllers\Api\JournalSettingsController;
use App\Http\Middleware\ConfirmedPassword;
use App\Http\Middleware\OwnerIsPresent;
use App\Models\Journal;
use App\Rules\LocaleCode;
use Illuminate\Support\Facades\Route;

/* Included by routes/api.php. The journals themselves; what is in them has other files. */

Route::controller(JournalController::class)->prefix('journals')->name('api.journals.')->group(function () {
    Route::get('/', 'index')->can('viewAny', Journal::class)->name('index');
    Route::get('{journal}', 'show')->can('view', 'journal')->name('show');

    Route::middleware([OwnerIsPresent::class, ConfirmedPassword::class])->group(function () {
        Route::post('/', 'store')->can('create', Journal::class)->name('store');
        Route::put('order', 'order')->can('create', Journal::class)->name('order');
        Route::patch('{journal}', 'update')->can('update', 'journal')->name('update');
        Route::delete('{journal}', 'destroy')->can('delete', 'journal')->name('destroy');
    });
});

Route::prefix('journals/{journal}')->name('api.journals.')->group(function () {
    Route::get('countries', CountryController::class)->middleware('public')->name('countries');

    Route::controller(JournalSettingsController::class)->prefix('settings/{group}')->name('settings.')->group(function () {
        Route::get('/', 'show')->can('manageSettings', 'journal')->name('show');
        Route::patch('/', 'update')->can('manageSettings', 'journal')->name('update');
    });

    Route::controller(JournalLanguageController::class)->prefix('languages')->name('languages.')
        ->where(['locale' => LocaleCode::PATTERN])
        ->group(function () {
            Route::get('/', 'index')->can('manageSettings', 'journal')->name('index');
            Route::get('available', 'available')->can('manageSettings', 'journal')->name('available');
            Route::post('/', 'store')->can('manageSettings', 'journal')->name('store');
            Route::patch('{locale}', 'update')->can('manageSettings', 'journal')->name('update');
            Route::delete('{locale}', 'destroy')->can('manageSettings', 'journal')->name('destroy');
            Route::post('{locale}/restore', 'restore')->can('update', 'journal')->name('restore');
        });
});
