<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettingsStore;

final class PluginServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PluginManager::class, fn (Application $app) => PluginManager::ofInstallation($app));
        $this->app->singleton(Extensions::class);
        $this->app->scoped(PluginSettingsStore::class);

        $this->app->make(PluginManager::class)->registerProviders();
    }

    public function boot(PluginManager $plugins): void
    {
        $plugins->bootProviders();
    }
}
