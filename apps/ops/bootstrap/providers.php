<?php

use App\Providers\ServerServiceProvider;
use App\Providers\TopicServiceProvider;
use App\Providers\WebsiteServiceProvider;
use Pkp\Core\CoreServiceProvider;
use Pkp\Galleys\GalleyServiceProvider;

return [
    CoreServiceProvider::class,
    GalleyServiceProvider::class,
    ServerServiceProvider::class,
    TopicServiceProvider::class,
    WebsiteServiceProvider::class,
];
