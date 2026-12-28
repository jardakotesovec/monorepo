<?php

namespace App\Providers;

use App\Extensions\Contracts\OaiFormat;
use App\Extensions\Contracts\PaymentMethod;
use App\Extensions\Contracts\Report;
use App\Extensions\Contracts\SearchEngine;
use App\Extensions\Contracts\TextExtractor;
use App\Extensions\Extensions;
use App\Oai\Formats\DublinCore;
use App\Oai\Formats\MarcXml;
use App\Oai\Formats\OaiMarc;
use App\Payments\Access;
use App\Payments\ManualPayment;
use App\Reports\CounterReport;
use App\Reports\UserReport;
use App\Search\CommandExtractor;
use App\Search\DatabaseEngine;
use App\Search\MarkupExtractor;
use App\Search\PlainTextExtractor;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

/** DOIs, payments, statistics, search and OAI. */
final class BusinessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Remembers what it loaded about a reader for as long as the request lasts.
        $this->app->scoped(Access::class);

        $this->app->bind(SearchEngine::class, fn (Application $app) => array_find(
            $app->make(Extensions::class)->all(SearchEngine::class),
            fn (SearchEngine $engine) => $engine->name() === config('ojs.search.engine'),
        ) ?? $app->make(DatabaseEngine::class));
    }

    public function boot(Extensions $extensions): void
    {
        $extensions->add(PaymentMethod::class, ManualPayment::class);
        $extensions->add(SearchEngine::class, DatabaseEngine::class);
        $extensions->add(TextExtractor::class, PlainTextExtractor::class);
        $extensions->add(TextExtractor::class, MarkupExtractor::class);
        $extensions->add(TextExtractor::class, CommandExtractor::class);
        $extensions->add(Report::class, CounterReport::class);
        $extensions->add(Report::class, UserReport::class);
        $extensions->add(OaiFormat::class, DublinCore::class);
        $extensions->add(OaiFormat::class, MarcXml::class);
        $extensions->add(OaiFormat::class, OaiMarc::class);
    }
}
