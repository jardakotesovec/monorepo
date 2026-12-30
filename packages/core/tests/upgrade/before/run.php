<?php

/*
| Adds to a database of 3.6 what no demo has: codes and prices of books, DOIs of chapters and files, usage, institutions,
| scheduled works, sections with an address, options of the theme. Run by compare/reference.sh, once for each database:
|
|   DB_DATABASE=… PUBLIC_FILES_DIR=… php packages/core/tests/upgrade/before/run.php {ojs|omp|ops}
|
| The ids are those of the public datasets (stable-3_3_0). Everything is written down here, nothing depends on chance or
| on today: two databases that are made on different days are the same.
*/

use Illuminate\Database\Capsule\Manager;
use Pkp\Core\Tests\Upgrade\Before\Rows;

$application = $argv[1];
// Not the packages of the reference: they are of another version, and would start it as a whole.
require __DIR__."/../../../../../apps/$application/vendor/autoload.php";
require __DIR__.'/Rows.php';

$database = new Manager;
$database->addConnection([
    'driver' => 'pgsql',
    'host' => getenv('PGHOST') ?: '127.0.0.1',
    'database' => getenv('DB_DATABASE'),
    'username' => getenv('PGUSER') ?: get_current_user(),
    'password' => getenv('PGPASSWORD') ?: '',
    'charset' => 'utf8',
]);
$rows = new Rows($database->getConnection(), $application);

// All of it or nothing: it cannot run twice.
$database->getConnection()->transaction(function () use ($rows, $application) {
    (require __DIR__.'/common.php')($rows);
    (require __DIR__."/$application.php")($rows);
});
