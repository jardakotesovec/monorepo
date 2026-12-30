<?php

use Illuminate\Support\Facades\Route;
use WebFeed\WorkFeed;

Route::get('gateway/plugin/WebFeedGatewayPlugin/{format}', WorkFeed::class)
    ->middleware(['readers', 'content', 'cache.headers:private;no_cache;etag'])
    ->name('show');
