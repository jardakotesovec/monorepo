<?php

use App\Providers\PressServiceProvider;
use App\Providers\TopicServiceProvider;
use App\Providers\WebsiteServiceProvider;
use Pkp\Core\CoreServiceProvider;
use Pkp\ReviewExport\ReviewExportServiceProvider;

return [
    CoreServiceProvider::class,
    ReviewExportServiceProvider::class,
    PressServiceProvider::class,
    TopicServiceProvider::class,
    WebsiteServiceProvider::class,
];
