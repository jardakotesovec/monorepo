<?php

/*
|--------------------------------------------------------------------------
| Settings of Open Journal Systems
|--------------------------------------------------------------------------
|
| Settings of a journal or of the whole site belong in the database, where
| they can be changed in the interface. What the person who runs the server
| decides is in packages/core/config/pkp.php for every application. Here is
| what only this one has. A key that is here replaces the one of the core.
|
*/

return [

    // Which application this is. For what starts before the definition is there: the core asks ApplicationDefinition.
    'app' => 'ojs',

    'version' => '4.0.0',

    // New journals start with the new one. The default theme, as in 3.6, is there as well.
    'theme' => 'eidos',

    // Ask PKP once a day for the newest version, and say which installation is asking.
    'updates' => [
        'check' => env('CHECK_FOR_UPDATES', true),
        'identify' => env('IDENTIFY_FOR_UPDATES', true),
        'url' => 'https://pkp.sfu.ca/ojs/xml/ojs-version.xml',
    ],

];
