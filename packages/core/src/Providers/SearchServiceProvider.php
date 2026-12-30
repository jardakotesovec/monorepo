<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Extensions\Contracts\TextExtractor;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Search\CommandExtractor;
use Pkp\Core\Search\DatabaseEngine;
use Pkp\Core\Search\MarkupExtractor;
use Pkp\Core\Search\PlainTextExtractor;

/** The engine that config('pkp.search.engine') names, and what reads the files of works for it. */
final class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SearchEngine::class, fn (Application $app) => array_find(
            $app->make(Extensions::class)->all(SearchEngine::class),
            fn (SearchEngine $engine) => $engine->name() === config('pkp.search.engine'),
        ) ?? $app->make(DatabaseEngine::class));
    }

    public function boot(Extensions $extensions): void
    {
        $extensions->add(SearchEngine::class, DatabaseEngine::class);
        $extensions->add(TextExtractor::class, PlainTextExtractor::class);
        $extensions->add(TextExtractor::class, MarkupExtractor::class);
        $extensions->add(TextExtractor::class, CommandExtractor::class);
    }
}
