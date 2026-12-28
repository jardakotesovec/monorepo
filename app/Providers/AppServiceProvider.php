<?php

namespace App\Providers;

use App\Access\AccessResolver;
use App\Access\PermissionMatrix;
use App\Auth\Impersonation;
use App\Fields\FieldRegistry;
use App\Models\Site;
use App\Support\AssocType;
use App\Support\CurrentJournal;
use App\Support\LocalePreference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The same for every request.
        $this->app->singleton(FieldRegistry::class);
        $this->app->singleton(PermissionMatrix::class);

        // Fresh for every request and every queued job.
        $this->app->scoped(LocalePreference::class);
        $this->app->scoped(CurrentJournal::class);
        $this->app->scoped(AccessResolver::class);
        $this->app->scoped(Impersonation::class);
        $this->app->scoped(Site::class, fn () => Site::query()->firstOrFail());
    }

    public function boot(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! $this->app->isProduction());
        Relation::morphMap(AssocType::MODELS);
    }
}
