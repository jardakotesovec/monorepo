<?php

use App\Providers\BusinessServiceProvider;
use App\Providers\JournalServiceProvider;
use App\Providers\TopicServiceProvider;
use App\Providers\WebsiteServiceProvider;
use Pkp\Core\CoreServiceProvider;
use Pkp\Galleys\GalleyServiceProvider;
use Pkp\ReviewExport\ReviewExportServiceProvider;

return [
    CoreServiceProvider::class,
    GalleyServiceProvider::class,
    ReviewExportServiceProvider::class,
    JournalServiceProvider::class,
    BusinessServiceProvider::class,
    TopicServiceProvider::class,
    WebsiteServiceProvider::class,
];
