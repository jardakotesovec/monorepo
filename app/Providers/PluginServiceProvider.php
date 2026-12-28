<?php

namespace App\Providers;

use App\Extensions\Extensions;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettingsStore;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class PluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PluginManager::class, fn (Application $app) => new PluginManager($app, $app->basePath('plugins')));
        $this->app->singleton(Extensions::class);
        $this->app->scoped(PluginSettingsStore::class);

        $this->app->make(PluginManager::class)->registerProviders();
    }

    public function boot(PluginManager $plugins): void
    {
        $plugins->bootProviders();
    }
}
