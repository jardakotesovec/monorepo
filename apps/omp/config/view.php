<?php

use Pkp\Core\Package;

return [

    /*
    | A press has no views of its own: its pages are in the themes, whose views
    | come before these, see Pkp\Core\Website\Themes.
    */

    'paths' => [
        Package::path('resources/views'),
    ],

    'compiled' => storage_path('framework/views'),

];
