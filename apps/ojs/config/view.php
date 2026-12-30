<?php

use Pkp\Core\Package;

return [

    /*
    | Views of the application. Those of the theme that the website uses come
    | before them, see Pkp\Core\Website\Themes.
    */

    'paths' => [
        resource_path('views'),
        // Last, so that the application can have its own version of any.
        Package::path('resources/views'),
    ],

    'compiled' => storage_path('framework/views'),

];
