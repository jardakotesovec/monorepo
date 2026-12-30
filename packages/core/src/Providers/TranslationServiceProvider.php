<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\FileLoader;
use Pkp\Core\Package;
use Pkp\Core\Translation\PoLoader;
use Pkp\Core\Translation\Translator;

final class TranslationServiceProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->alias('translation.loader', PoLoader::class);
        $this->app->singleton('translation.loader', fn (Application $app) => new PoLoader(
            $app['files'],
            new FileLoader($app['files'], [base_path('vendor/laravel/framework/src/Illuminate/Translation/lang'), $app->langPath()]),
            storage_path('framework/lang'),
            ! $app->isProduction(),
            // The application words again what it calls otherwise.
            Package::path('lang'),
            $app->langPath(),
        ));

        $this->app->singleton('translator', function (Application $app) {
            $translator = new Translator($app['translation.loader'], $app->getLocale());
            $translator->setFallback($app->getFallbackLocale());

            return $translator;
        });
    }

    public function provides(): array
    {
        return ['translator', 'translation.loader', PoLoader::class];
    }
}
