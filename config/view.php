<?php

return [

    /*
    | Views of the application. Those of Eidos are always there, because every
    | page needs its layouts and other themes only have what they change. The
    | theme of a journal comes before them, see App\Website\Themes.
    */

    'paths' => [
        base_path('plugins/eidos/resources/views'),
        resource_path('views'),
    ],

    'compiled' => storage_path('framework/views'),

];
