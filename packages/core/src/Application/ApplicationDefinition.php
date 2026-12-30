<?php

namespace Pkp\Core\Application;

use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Model;

/**
 * What an application is: its names, tables, stages, and what it adds to the models of the core. Each has one, in app/, and binds
 * it in its provider.
 *
 * It is a list. A method returns names, enum cases, classes and objects, without a condition or a query. An answer that needs
 * code is a class of the application, bound in its TopicServiceProvider. What the core does not need to know is in neither:
 * when something is published, who may download it, what its pages show.
 *
 * Take it in a constructor. current() is for models, enums, migrations and views, which have none.
 */
abstract class ApplicationDefinition
{
    /** The most methods that this class may have, see BorderTest. Before there is another question, move one into the applications. */
    public const int LIMIT = 20;

    final public static function current(): self
    {
        return app(self::class);
    }

    // What every application says

    /** For people. */
    abstract public function name(): string;

    /** In the table of installed versions and towards other servers. */
    abstract public function product(): string;

    abstract public function homepage(): string;

    abstract public function context(): ContextTable;

    abstract public function section(): SectionTable;

    /** @return class-string<Model> what readers get: a galley, a publication format */
    abstract public function representation(): string;

    /** The address of the page of a work below that of its context, `article/view`. */
    abstract public function workPath(): string;

    /** @return non-empty-list<WorkflowStage> the way of a submission until it is done. Roles and assignments are configured for these */
    abstract public function stages(): array;

    /** What editors can decide, in the order of the buttons. */
    abstract public function decisions(): Decisions;

    // What an application says if it has something to say

    /** @return array<int, class-string<Model>> further numbers in the assoc_type columns. That of the representation is known */
    public function models(): array
    {
        return [];
    }

    /**
     * What the models of the core have here, by its name. Written in the model that it leads to, as `Chapter::of()`.
     *
     * @return array<class-string<Model>, array<string, Closure(never): Relation<covariant Model, covariant Model, *>>>
     */
    public function relations(): array
    {
        return [];
    }

    /**
     * Stored in the table of settings, validated and in the API. Some of a context are read by the core, but what they allow is
     * different in each application: `publishing_mode`, `enabled_doi_types`, `enable_publisher_id` and the patterns of DOIs.
     *
     * @return array<class-string<Model>, list<Field>>
     */
    public function fields(): array
    {
        return [];
    }

    /** @return array<class-string<Model>, array<string, string>> for columns that a migration of the application has added, and for `event_type` of EventLogEntry the events that only it has */
    public function casts(): array
    {
        return [];
    }

    /** @return list<class-string<TemplateMail>> emails whose texts a manager can change */
    public function mailables(): array
    {
        return [];
    }

    /** @return non-empty-list<VersionStage> what a version can be, in this order. When one of the last kind is online, the submission is done */
    public function versionStages(): array
    {
        return VersionStage::cases();
    }

    /** @return non-empty-list<WizardStep> what an author goes through, in this order. Further ones are a SubmissionStep, as those of plugins */
    public function wizardSteps(): array
    {
        return WizardStep::cases();
    }
}
