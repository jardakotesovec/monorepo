<?php

return [

    'name' => env('APP_NAME', 'Open Preprint Systems'),

    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // Version 3 could have another one, and what it has encrypted is still there.
    'cipher' => env('APP_CIPHER', 'AES-256-CBC'),

    'maintenance' => ['driver' => env('APP_MAINTENANCE_DRIVER', 'file')],

    // Everything else is as Laravel has it.

];
