<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework.
    |
    */

    'default' => 'local',

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Both are directories on the server.
    |
    */

    'disks' => [

        // Submission files, publication formats and everything else that is not for everybody.
        'local' => [
            'driver' => 'local',
            'root' => env('FILES_DIR', storage_path('app/private')),
            'throw' => true,
        ],

        // Logos, covers and images in texts. Sent by PublicFileController, which keeps scripts
        // in them from running. So this directory should not be open to the web server itself.
        'public' => [
            'driver' => 'local',
            'root' => env('PUBLIC_FILES_DIR', storage_path('app/public')),
            'url' => env('PUBLIC_FILES_URL', rtrim(env('APP_URL', 'http://localhost'), '/').'/public'),
            'visibility' => 'public',
            'throw' => true,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [],

];
