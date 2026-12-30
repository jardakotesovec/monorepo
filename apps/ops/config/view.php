<?php

use Pkp\Core\Package;

return [

    /*
    | The application has no views of its own: the pages for readers are in the
    | theme that the website uses, see Pkp\Core\Website\Themes. The first one
    | needs resource_path('views') here, before those of the core.
    */

    'paths' => [
        Package::path('resources/views'),
    ],

    'compiled' => storage_path('framework/views'),

];
