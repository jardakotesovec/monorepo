<?php

return [

    'connections' => [
        // The names of the tables that OMP 3.6 has.
        'database' => [
            'driver' => 'database',
            'table' => 'jobs',
            'queue' => 'queue',
            'retry_after' => 610,
            'after_commit' => true,
        ],
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => 'default',
            // Longer than any job takes, or a second worker would begin it again.
            'retry_after' => 610,
            'block_for' => null,
            'after_commit' => true,
        ],
    ],

    'batching' => [
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'job_batches',
    ],

    'failed' => [
        'driver' => 'database',
        'database' => env('DB_CONNECTION', 'mysql'),
        'table' => 'failed_jobs',
    ],

];
