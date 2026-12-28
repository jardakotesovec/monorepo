<?php

use Doaj\Http\ArticleController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:importExport,journal')->controller(ArticleController::class)->group(function () {
    Route::get('articles', 'index')->name('articles.index');
    Route::post('articles/register', 'register')->name('articles.register');
    Route::post('articles/markRegistered', 'markRegistered')->name('articles.markRegistered');
});
