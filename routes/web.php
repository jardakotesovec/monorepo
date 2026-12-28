<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pages of the site and its journals
|--------------------------------------------------------------------------
*/

require __DIR__.'/web/notifications.php';
require __DIR__.'/web/files.php';
require __DIR__.'/web/interoperability.php';
require __DIR__.'/web/editorial.php';

// Pages that the site has as well as every journal.
Route::prefix('index')->name('site.')->group(__DIR__.'/web/accounts.php');
Route::prefix('{journal}')->name('journal.')->group(__DIR__.'/web/accounts.php');

// The pages for readers, last: pages that managers wrote can have any address that is left.
require __DIR__.'/web/site.php';
