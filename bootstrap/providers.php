<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthServiceProvider;
use App\Providers\BusinessServiceProvider;
use App\Providers\OpenApiServiceProvider;
use App\Providers\OperationServiceProvider;
use App\Providers\PluginServiceProvider;
use App\Providers\RouteServiceProvider;
use App\Providers\TranslationServiceProvider;
use App\Providers\WebsiteServiceProvider;

return [
    TranslationServiceProvider::class,
    AppServiceProvider::class,
    AuthServiceProvider::class,
    RouteServiceProvider::class,
    PluginServiceProvider::class,
    OperationServiceProvider::class,
    OpenApiServiceProvider::class,
    BusinessServiceProvider::class,
    WebsiteServiceProvider::class,
];
