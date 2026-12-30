<?php

use Illuminate\Support\Facades\Route;
use Pkp\Core\Package;

/*
|--------------------------------------------------------------------------
| Pages of the site and its journals
|--------------------------------------------------------------------------
*/

require Package::path('routes/web/notifications.php');
require Package::path('routes/web/files.php');
require Package::path('routes/web/sushi.php');
require Package::path('routes/web/interoperability.php');

$pages = ['dois', 'manageIssues', 'payments', 'reviewer', 'stats'];
require Package::path('routes/web/editorial.php');

// Pages that the site has as well as every journal.
Route::prefix('index')->name('site.')->group(Package::path('routes/web/accounts.php'));
Route::prefix('{context}')->name('context.')->group(Package::path('routes/web/accounts.php'));

// The pages for readers, last: pages that managers wrote can have any address that is left.
require __DIR__.'/web/site.php';
