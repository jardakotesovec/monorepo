<?php

/*
| Makes a database of version 3 as damaged, or as large, as some that have been in use for twenty years. run.sh calls it
| between loading a dump and the first upgrade:
|
|   php packages/core/tests/upgrade/old/run.php {damage|grow} {ojs|omp|ops} [submissions] [rows of usage]
|
| DB_CONNECTION, DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD say where, and DB_DATABASE names the database, FILES_DIR
| the files. The ids are those of the public datasets. What the database itself refuses cannot be in it: each such row is
| left out and named, so that the same list serves for databases with and without foreign keys.
*/

use Illuminate\Database\Capsule\Manager;
use Pkp\Core\Tests\Upgrade\Old\OldDatabase;

[, $what, $application] = $argv;
require __DIR__."/../../../../../apps/$application/vendor/autoload.php";
require __DIR__.'/OldDatabase.php';

$driver = getenv('DB_CONNECTION') ?: 'pgsql';
$manager = new Manager;
$manager->addConnection([
    'driver' => $driver,
    'host' => getenv('DB_HOST'),
    'port' => getenv('DB_PORT'),
    'database' => getenv('DB_DATABASE'),
    'username' => getenv('DB_USERNAME'),
    'password' => getenv('DB_PASSWORD') ?: '',
    'charset' => 'utf8',
    'collation' => 'utf8_general_ci',
    // As version 3 connects: an empty date is only a warning.
    'strict' => false,
    'modes' => [],
]);

(require __DIR__."/$what.php")(new OldDatabase($manager->getConnection(), $application), ...array_map(intval(...), array_slice($argv, 3)));
