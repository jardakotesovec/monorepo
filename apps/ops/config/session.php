<?php

return [

    'lifetime' => (int) env('SESSION_LIFETIME', 60 * 24 * 7),

    // Another name than OJS has, which can be on the same host.
    'cookie' => env('SESSION_COOKIE', 'ops-session'),

    'serialization' => 'json',

];
