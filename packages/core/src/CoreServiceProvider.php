<?php

namespace Pkp\Core;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Sanctum\Console\Commands\PruneExpired;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\PermissionMatrix;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Events\AccountCreated;
use Pkp\Core\Events\AnnouncementSent;
use Pkp\Core\Events\CommentPosted;
use Pkp\Core\Events\CommentReported;
use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Events\ContextDeleting;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Events\InvitationSent;
use Pkp\Core\Events\MastheadVisibilityChanged;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Events\PasswordResetRequested;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationDeleted;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Events\ReviewRequestAnswered;
use Pkp\Core\Events\ReviewSubmitted;
use Pkp\Core\Events\RolesEnded;
use Pkp\Core\Events\SubmissionDeleted;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Events\SubmissionFileDeleted;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Events\SubmissionImported;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Mail\Mailables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\PublicReviews;
use Pkp\Core\Support\AssocType;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\LocalePreference;

/** Everything that an application has as soon as it requires this package. What it adds is in its own providers. */
final class CoreServiceProvider extends ServiceProvider
{
    private const array PROVIDERS = [
        Providers\TranslationServiceProvider::class,
        Providers\AuthServiceProvider::class,
        Providers\RouteServiceProvider::class,
        Providers\PluginServiceProvider::class,
        Providers\OperationServiceProvider::class,
        Providers\OpenApiServiceProvider::class,
        Providers\SearchServiceProvider::class,
        Providers\StatisticsServiceProvider::class,
        Providers\ThemeServiceProvider::class,
    ];

    /** Laravel finds the listeners of an application by itself, but not those of a package. */
    private const array LISTENERS = [
        AccountCreated::class => [[Listeners\SendAccountMails::class, 'handleAccountCreated']],
        AnnouncementSent::class => [Listeners\SendAnnouncement::class],
        CommentPosted::class => [[Listeners\TellModerators::class, 'handleCommentPosted']],
        CommentReported::class => [[Listeners\TellModerators::class, 'handleCommentReported']],
        ContextAvailabilityChanged::class => [[Listeners\KeepTombstones::class, 'handleContextAvailabilityChanged']],
        ContextDeleting::class => [[Listeners\KeepTombstones::class, 'handleContextDeleting']],
        DecisionRecorded::class => [[Listeners\KeepDois::class, 'handleDecisionRecorded'], [Listeners\KeepOrcidRecords::class, 'handleDecisionRecorded']],
        InvitationSent::class => [[Listeners\SendAccountMails::class, 'handleInvitationSent']],
        MastheadVisibilityChanged::class => [[Listeners\SendAccountMails::class, 'handleMastheadVisibilityChanged']],
        MessageSending::class => [Listeners\ApplySenderRules::class],
        MessageSent::class => [Listeners\LogSentMail::class],
        OrcidDepositRequested::class => [[Listeners\KeepOrcidRecords::class, 'handleOrcidDepositRequested']],
        PasswordResetRequested::class => [[Listeners\SendAccountMails::class, 'handlePasswordResetRequested']],
        PublicationChanged::class => [[Listeners\KeepDois::class, 'handlePublicationChanged'], [Listeners\KeepOrcidRecords::class, 'handlePublicationChanged'], [Listeners\KeepSearchIndex::class, 'handleChanged']],
        PublicationDeleted::class => [[Listeners\KeepDois::class, 'handlePublicationDeleted'], [Listeners\KeepSearchIndex::class, 'handlePublicationDeleted']],
        PublicationPublished::class => [[Listeners\KeepDois::class, 'handlePublicationPublished'], [Listeners\KeepOrcidRecords::class, 'handlePublicationPublished'], [Listeners\KeepSearchIndex::class, 'handlePublished'], [Listeners\KeepTombstones::class, 'handlePublicationPublished'], [Listeners\TellAuthors::class, 'handlePublicationPublished']],
        PublicationScheduled::class => [[Listeners\KeepDois::class, 'handlePublicationScheduled']],
        PublicationUnpublished::class => [[Listeners\KeepDois::class, 'handlePublicationUnpublished'], [Listeners\KeepSearchIndex::class, 'handleUnpublished'], [Listeners\KeepTombstones::class, 'handlePublicationUnpublished'], [Listeners\TellAuthors::class, 'handlePublicationUnpublished']],
        PublicationVersionCreated::class => [[Listeners\KeepDois::class, 'handlePublicationVersionCreated'], Listeners\ContinueLookUp::class, [Listeners\TellAuthors::class, 'handlePublicationVersionCreated']],
        ReviewAssignmentChanged::class => [[Listeners\KeepOrcidRecords::class, 'handleReviewAssignmentChanged']],
        ReviewRequestAnswered::class => [[Listeners\TellEditorsAboutReviews::class, 'handleReviewRequestAnswered']],
        ReviewSubmitted::class => [[Listeners\TellEditorsAboutReviews::class, 'handleReviewSubmitted']],
        RolesEnded::class => [[Listeners\SendAccountMails::class, 'handleRolesEnded']],
        SubmissionDeleted::class => [[Listeners\KeepDois::class, 'handleSubmissionDeleted'], [Listeners\KeepSearchIndex::class, 'handleSubmissionDeleted']],
        SubmissionFileAdded::class => [[Listeners\FollowRevisions::class, 'handleSubmissionFileAdded'], [Listeners\KeepSearchIndex::class, 'handleFileAdded']],
        SubmissionFileDeleted::class => [[Listeners\FollowRevisions::class, 'handleSubmissionFileDeleted'], [Listeners\KeepSearchIndex::class, 'handleFileDeleted']],
        SubmissionFileRevised::class => [[Listeners\FollowRevisions::class, 'handleSubmissionFileRevised'], [Listeners\KeepSearchIndex::class, 'handleFileRevised']],
        SubmissionImported::class => [[Listeners\KeepSearchIndex::class, 'handleImported']],
        SubmissionStageChanged::class => [[Listeners\CreateTasksOfStage::class, 'handleSubmissionStageChanged'], Listeners\FollowWorkRequests::class],
        SubmissionSubmitted::class => [[Listeners\KeepDois::class, 'handleSubmissionSubmitted'], [Listeners\CreateTasksOfStage::class, 'handleSubmissionSubmitted'], [Listeners\TellAuthors::class, 'handleSubmissionSubmitted']],
        TransactionCommitted::class => [Listeners\ReleaseSavepoint::class],
        TransactionRolledBack::class => [Listeners\ReleaseSavepoint::class],
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(Package::path('config/pkp.php'), 'pkp');

        // The same for every request.
        $this->app->singleton(FieldRegistry::class);
        $this->app->singleton(PermissionMatrix::class);
        $this->app->singleton(Decisions::class, fn () => ApplicationDefinition::current()->decisions());

        // Fresh for every request and every queued job.
        $this->app->scoped(LocalePreference::class);
        $this->app->scoped(CurrentContext::class);
        $this->app->scoped(AccessResolver::class);
        $this->app->scoped(Impersonation::class);
        $this->app->scoped(PublicReviews::class);
        $this->app->scoped(Site::class, fn () => Site::query()->firstOrFail());

        array_map($this->app->register(...), self::PROVIDERS);

        // Or the framework would put its own in their place as soon as somebody asks for them.
        $this->app->booting(fn () => $this->app->removeDeferredServices(['translator', 'translation.loader']));
    }

    public function boot(ApplicationDefinition $application, FieldRegistry $fields): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! $this->app->isProduction());
        Relation::morphMap(AssocType::models());
        $this->extendModels($application, $fields);
        $this->callAfterResolving(Mailables::class, fn (Mailables $mailables) => array_map($mailables->addOwn(...), $application->mailables()));

        // The tables that every application has. Those of a context, a section and a version are its own.
        $this->loadMigrationsFrom(Package::path('database/migrations'));

        foreach (self::LISTENERS as $event => $listeners) {
            array_walk($listeners, fn ($listener) => Event::listen($event, $listener));
        }

        Context::updating(function (Context $context) {
            if ($context->isDirty('registration_agency')) {
                $this->app->make(RegistrationAgencies::class)->limitTypes($context);
            }
        });

        // Factories are beside the models: Pkp\Core\Database\Factories for those of the core.
        Factory::guessFactoryNamesUsing(fn (string $model) => Str::startsWith($model, __NAMESPACE__)
            ? __NAMESPACE__.'\\Database\\Factories\\'.class_basename($model).'Factory'
            : 'Database\\Factories\\'.class_basename($model).'Factory');

        $this->commands([
            Console\Commands\CheckForUpdates::class,
            Console\Commands\ClearMessages::class,
            Console\Commands\ConvertConfig::class,
            Console\Commands\ConvertToUtf8mb4::class,
            Console\Commands\DescribeModels::class,
            Console\Commands\ExportFile::class,
            Console\Commands\ImportFile::class,
            Console\Commands\Install::class,
            Console\Commands\InstallPlugin::class,
            Console\Commands\ListPlugins::class,
            Console\Commands\ListTools::class,
            Console\Commands\LookUpOldReferences::class,
            Console\Commands\ProcessUsage::class,
            Console\Commands\RebuildSearchIndex::class,
            Console\Commands\RemovePlugin::class,
            Console\Commands\RewriteIdentity::class,
            Console\Commands\UpdateRor::class,
            Console\Commands\Upgrade::class,
            Console\Commands\WriteApiDocument::class,
            // Sanctum registers it only on the console, but without cron the schedule runs in a web request.
            PruneExpired::class,
        ]);
    }

    /** What the models of the core have in this application beside what they have in every one. */
    private function extendModels(ApplicationDefinition $application, FieldRegistry $registry): void
    {
        foreach ($application->relations() as $model => $relations) {
            foreach ($relations as $name => $relation) {
                $model::resolveRelationUsing($name, $relation);
            }
        }

        foreach ($application->fields() as $model => $fields) {
            $registry->add($model, ...$fields);
        }

        foreach ($application->casts() as $model => $casts) {
            $model::addCasts($casts);
        }
    }
}
