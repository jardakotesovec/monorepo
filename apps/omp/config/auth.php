<?php

use Pkp\Core\Models\User;

return [

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
            'remember' => (int) env('AUTH_REMEMBER_MINUTES', 60 * 24 * 30),
        ],

        // API keys that were created before version 4.
        'legacy-token' => [
            'driver' => 'legacy-token',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'pkp',
            'model' => User::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => (int) env('AUTH_PASSWORD_RESET_MINUTES', 120),
            'throttle' => 60,
        ],
    ],

];
