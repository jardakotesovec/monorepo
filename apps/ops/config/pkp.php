<?php

/* What the person who runs the server decides is in packages/core/config/pkp.php. A key that is here replaces the one there. */

return [

    // Which application this is. For what starts before the definition is there: the core asks ApplicationDefinition.
    'app' => 'ops',

    'version' => '4.0.0',

    'updates' => [
        'check' => env('CHECK_FOR_UPDATES', true),
        'identify' => env('IDENTIFY_FOR_UPDATES', true),
        'url' => 'https://pkp.sfu.ca/ops/xml/ops-version.xml',
    ],

];
