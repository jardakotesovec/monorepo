<?php

use Pkp\Core\Package;

return [

    'default' => env('DB_CONNECTION', 'mysql'),

    // The connections are the same in every application.
    ...require Package::path('config/database.php'),

];
