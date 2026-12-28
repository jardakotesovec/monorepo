<?php

use AnnouncementFeed\AnnouncementFeed;
use Illuminate\Support\Facades\Route;

Route::get('gateway/plugin/AnnouncementFeedGatewayPlugin/{format}', AnnouncementFeed::class)
    ->middleware(['readers', 'cache.headers:private;no_cache;etag'])
    ->name('show');
