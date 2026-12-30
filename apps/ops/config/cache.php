<?php

return [

    'default' => env('CACHE_STORE', 'file'),

    'prefix' => env('CACHE_PREFIX', 'ops-cache-'),

    'stores' => [
        // With locks in a directory of their own, an upgrade can take back those of jobs that never ran.
        'file' => [
            'driver' => 'file',
            'path' => storage_path('framework/cache/data'),
            'lock_path' => storage_path('framework/cache/locks'),
        ],
    ],

    'serializable_classes' => false,

];
