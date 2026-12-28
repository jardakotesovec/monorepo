<?php

namespace App\Providers;

use App\Background\TaskHistory;
use App\Background\WebRunner;
use App\Support\HealthCheck;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

/** What the person who runs the server configures in config/ojs.php. */
final class OperationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($proxies = config('ojs.trusted_proxies')) {
            TrustProxies::at($proxies);
        }

        // The second for a site behind a proxy that TRUSTED_PROXIES does not name: its requests seem to come over http.
        if (config('ojs.force_https') || str_starts_with(config('app.url'), 'https://')) {
            URL::forceHttps();
        }

        Http::globalOptions(array_filter([
            'headers' => ['User-Agent' => 'ojs2/'.config('ojs.version')],
            'proxy' => config('ojs.proxy'),
        ]));

        $this->optimizes(clear: 'lang:clear', key: 'translations');

        Event::subscribe(TaskHistory::class);
        Event::listen(DiagnosingHealth::class, HealthCheck::class);

        if (! $this->app->runningInConsole()) {
            $this->app->terminating(fn () => $this->app->make(WebRunner::class)->run());
        }
    }
}
