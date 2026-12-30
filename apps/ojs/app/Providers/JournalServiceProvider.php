<?php

namespace App\Providers;

use App\Enums\JournalNotification;
use App\JournalDefinition;
use App\Notifications\PaymentNotifications;
use App\Policies\CompletedPaymentPolicy;
use App\Policies\OpenPaymentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Extensions\Contracts\NotificationOwner;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\NotificationTypes;
use Pkp\Core\Providers\RouteServiceProvider;
use Pkp\Core\Website\Slots;

/** What a journal system adds to the core. What it is says the JournalDefinition. */
final class JournalServiceProvider extends ServiceProvider
{
    public array $singletons = [ApplicationDefinition::class => JournalDefinition::class];

    public function register(): void
    {
        $this->callAfterResolving(Slots::class, fn (Slots $slots) => $slots->offer('issue.header'));
    }

    public function boot(Extensions $extensions, NotificationTypes $notifications): void
    {
        $this->definePermissions();

        Route::patterns(array_fill_keys([
            'completedPayment', 'issue', 'openPayment', 'subscription', 'subscriptionType',
        ], RouteServiceProvider::ID));

        $extensions->add(NotificationOwner::class, PaymentNotifications::class);
        $notifications->add(JournalNotification::class);
    }

    /** What the policy of the journal does not know. */
    private function definePermissions(): void
    {
        Gate::define('manageIssues', fn (User $user, Journal $journal) => $user->accessIn($journal)->has(ContextPermission::ManageIssues));
        Gate::define('manageSubscriptions', fn (User $user, Journal $journal) => $user->accessIn($journal)->has(ContextPermission::ManageSubscriptions));

        // Of who can pay and who can see it the core knows nothing: authors pay fees, readers buy.
        Gate::policy(OpenPayment::class, OpenPaymentPolicy::class);
        Gate::policy(CompletedPayment::class, CompletedPaymentPolicy::class);
    }
}
