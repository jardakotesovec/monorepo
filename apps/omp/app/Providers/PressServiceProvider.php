<?php

namespace App\Providers;

use App\Access\PressPermission;
use App\Catalog\Shelf;
use App\Listeners\BuryFormats;
use App\Models\PublicationFormat;
use App\Oai\DublinCore;
use App\Onix\CodeLists;
use App\Onix\Thema;
use App\Onix\ThemaSubjects;
use App\Policies\CompletedPaymentPolicy;
use App\Policies\OpenPaymentPolicy;
use App\PressDefinition;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Access\PermissionMatrix;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Contracts\TermSource;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\ManualPayment;
use Pkp\Core\Providers\RouteServiceProvider;

/** What a press adds to the core. What it is says the PressDefinition. */
final class PressServiceProvider extends ServiceProvider
{
    public array $singletons = [ApplicationDefinition::class => PressDefinition::class, CodeLists::class, Thema::class];

    public function boot(PermissionMatrix $permissions, Extensions $extensions): void
    {
        Route::patterns(array_fill_keys(['chapter', 'completedPayment', 'entry', 'openPayment', 'publicationFormat', 'representative'], RouteServiceProvider::ID));

        foreach (PressPermission::cases() as $permission) {
            $permissions->grant($permission, Role::SiteAdmin, Role::Manager);
            Gate::define($permission->value, fn (User $user, Press $press) => $user->accessIn($press)->has($permission));
        }

        // Who pays for what is known by the application only.
        Gate::policy(OpenPayment::class, OpenPaymentPolicy::class);
        Gate::policy(CompletedPayment::class, CompletedPaymentPolicy::class);

        $extensions->add(OaiFormat::class, DublinCore::class);
        $extensions->add(PaymentMethod::class, ManualPayment::class);
        $extensions->add(TermSource::class, ThemaSubjects::class);

        Series::deleting(fn (Series $series) => new Shelf($series)->clear());
        Category::deleting(fn (Category $category) => new Shelf($category)->clear());

        $changed = fn (PublicationFormat $format) => $this->app->make(BuryFormats::class)->handleFormat($format);
        PublicationFormat::updated($changed);
        PublicationFormat::deleted($changed);
    }
}
