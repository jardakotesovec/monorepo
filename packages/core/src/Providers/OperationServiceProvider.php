<?php

namespace Pkp\Core\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Background\TaskHistory;
use Pkp\Core\Background\WebRunner;
use Pkp\Core\Support\HealthCheck;

/** What the person who runs the server configures in config/pkp.php. */
final class OperationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($proxies = config('pkp.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // The second for a site behind a proxy that TRUSTED_PROXIES does not name: its requests seem to come over http.
        if (config('pkp.force_https') || str_starts_with(config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        Http::globalOptions(array_filter([
            'headers' => ['User-Agent' => ApplicationDefinition::current()->product().'/'.config('pkp.version')],
            'proxy' => config('pkp.proxy'),
        ]));

        $this->optimizes(clear: 'lang:clear', key: 'translations');

        Event::subscribe(TaskHistory::class);
        Event::listen(DiagnosingHealth::class, HealthCheck::class);

        if (! $this->app->runningInConsole()) {
            $this->app->terminating(fn () => $this->app->make(WebRunner::class)->run());
        }
    }
}
