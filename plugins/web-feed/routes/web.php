<?php

use Illuminate\Support\Facades\Route;
use WebFeed\ArticleFeed;

Route::get('gateway/plugin/WebFeedGatewayPlugin/{format}', ArticleFeed::class)
    ->middleware(['readers', 'content', 'cache.headers:private;no_cache;etag'])
    ->name('show');
