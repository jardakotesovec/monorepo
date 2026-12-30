<?php

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\NullHandler;

return [

    'channels' => [
        // One file for each day, so that they do not grow for ever.
        'stack' => [
            'driver' => 'stack',
            'channels' => explode(',', (string) env('LOG_STACK', 'daily')),
            'ignore_exceptions' => false,
        ],

        'audit' => env('LOG_AUDIT', true) ? [
            'driver' => 'daily',
            'path' => storage_path('logs/audit.log'),
            'level' => 'debug',
            'max_files' => env('LOG_AUDIT_DAYS', 90),
            'permission' => 0640,
            'formatter' => JsonFormatter::class,
        ] : [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],
    ],

];
