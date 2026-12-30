<?php

namespace App\Providers;

use App\Access\Posting;
use App\Oai\DublinCore;
use App\ServerDefinition;
use App\Submissions\GalleysStep;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Access\PermissionMatrix;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\User;

/** What a preprint server adds to the core. What it is says the ServerDefinition. */
final class ServerServiceProvider extends ServiceProvider
{
    public array $singletons = [ApplicationDefinition::class => ServerDefinition::class];

    public function boot(Extensions $extensions, PermissionMatrix $permissions): void
    {
        $extensions->add(SubmissionStep::class, GalleysStep::class);
        $extensions->add(OaiFormat::class, DublinCore::class);

        // Until a version is posted. See PublicationPolicy::manageGalleys().
        $permissions->grant(SubmissionPermission::ManageGalleys, Role::Author);

        // Who posts and who takes offline is all in Posting.
        Gate::before(fn (User $user, string $ability, array $arguments) => $this->app->make(Posting::class)->allowsAuthor($user, $ability, $arguments));
        Gate::define('takeOffline', [Posting::class, 'canTakeOffline']);
    }
}
