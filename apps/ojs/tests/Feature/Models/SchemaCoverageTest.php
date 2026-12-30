<?php

namespace Tests\Feature\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\ContributorCredit;
use Pkp\Core\Models\EditorialTaskParticipant;
use Pkp\Core\Models\FailedJob;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\QueuedJob;
use Pkp\Core\Models\ScheduledTask;
use Pkp\Core\Models\SettingRow;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Models\TermRow;
use Pkp\Core\Models\TombstoneSetObject;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Models\UserGroupStage;
use Pkp\Core\Package;
use Pkp\Galleys\Galley;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** The models and the database fit together: nothing is forgotten and nothing is misspelt. */
final class SchemaCoverageTest extends TestCase
{
    use RefreshDatabase;

    private const array LARAVEL_TABLES = [
        'migrations', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'cache', 'cache_locks',
        'password_reset_tokens', 'personal_access_tokens',
    ];

    private const array TABLES_WITHOUT_MODEL = [
        // Pivots of many-to-many relations.
        'custom_issue_orders', // Journal::customIssueOrder()
        'custom_section_orders', // Issue::customSectionOrder()
        'edit_task_template_user_groups', // EditorialTaskTemplate::userGroups()
        'email_log_users', // EmailLogEntry::recipientUsers()
        'email_template_user_groups', // EmailTemplate::userGroups()
        'publication_categories', // Publication::categories()
        'review_files', // ReviewAssignment::files()
        'review_round_author_response_authors', // ReviewRoundAuthorResponse::contributors()
        'review_round_files', // ReviewRound::files()
        'user_interests', // User::interestEntries()

        // Filled and summed up in bulk while usage logs are processed.
        'metrics_counter_submission_daily',
        'metrics_counter_submission_institution_daily',
        'metrics_submission_geo_daily',
        'usage_stats_institution_temporary_records',
        'usage_stats_total_temporary_records',
        'usage_stats_unique_item_investigations_temporary_records',
        'usage_stats_unique_item_requests_temporary_records',

        // Of the example plugin.
        'funding_grants',

        // Not used. Kept for the data of existing installations.
        'filters',
        'filter_groups',
    ];

    private const array SETTINGS_TABLES_WITHOUT_FIELDS = [
        'plugin_settings', // Belongs to the plugins, not to a model.
        'notification_subscription_settings', // Rows of their own, see NotificationOptOut.

        // Not used. Kept for the data of existing installations.
        'filter_settings',
        'navigation_menu_item_assignment_settings',
    ];

    private const array MODELS_WITHOUT_FACTORY = [
        Site::class, // There is one, see TestCase::createSite().
        SettingRow::class, TermRow::class, // Rows that only the fields read.
        FailedJob::class, QueuedJob::class, ScheduledTask::class, // The queue and the scheduler write them.

        // Made through the model they belong to.
        ContributorCredit::class, EditorialTaskParticipant::class, SubmissionFileRevision::class,
        TombstoneSetObject::class, UserGroupMembership::class, UserGroupStage::class,
    ];

    /** The casts that fit a column type, by the names of PostgreSQL, MySQL and MariaDB. Null accepts any. */
    private const array CASTS = [
        'bool' => ['boolean'],
        'int2' => null,
        'tinyint' => null,
        'smallint' => null,
        'float8' => ['float'],
        'double' => ['float'],
        'numeric' => ['decimal'],
        'decimal' => ['decimal'],
        'date' => ['date', 'datetime'],
        'timestamp' => ['date', 'datetime'],
        'datetime' => ['date', 'datetime'],
        'json' => ['array'],
        'jsonb' => ['array'],
    ];

    public function test_every_table_has_a_model(): void
    {
        $tables = array_filter($this->tables(), fn (string $table) => ! str_ends_with($table, '_settings'));
        $used = array_map(fn (string $class) => (new $class)->getTable(), $this->models());

        $this->assertSame([], array_values(array_diff($tables, $used, self::LARAVEL_TABLES, self::TABLES_WITHOUT_MODEL)), 'Tables without a model.');
        $this->assertSame([], array_values(array_intersect(self::TABLES_WITHOUT_MODEL, array_diff($used, [(new ContributorCredit)->getTable()]))), 'Listed as without a model, but there is one.');
        $this->assertSame([], array_values(array_diff(self::TABLES_WITHOUT_MODEL, $tables)), 'Listed tables that do not exist.');
    }

    public function test_every_settings_table_belongs_to_a_model_with_fields(): void
    {
        $tables = array_filter($this->tables(), fn (string $table) => str_ends_with($table, '_settings'));
        $used = [];

        foreach ($this->models() as $class) {
            if (method_exists($class, 'getSettingsTable')) {
                $used[] = $table = (new $class)->getSettingsTable();
                $this->assertContains($table, $tables, "The settings table of $class does not exist.");
                $this->assertTrue(Schema::hasColumns($table, [(new $class)->getKeyName(), 'locale', 'setting_name', 'setting_value']), $table);
            }
        }

        $this->assertSame([], array_values(array_diff($tables, $used, self::SETTINGS_TABLES_WITHOUT_FIELDS)), 'Settings tables without a model.');
        $this->assertSame([], array_values(array_diff(self::SETTINGS_TABLES_WITHOUT_FIELDS, $tables)), 'Listed tables that do not exist.');
    }

    public function test_fields_do_not_hide_columns_or_each_other(): void
    {
        foreach ($this->models() as $class) {
            if (! method_exists($class, 'getSettingsTable')) {
                continue;
            }

            $fields = app(FieldRegistry::class)->for($class);
            $names = array_column($fields, 'name');
            $storageNames = array_column($fields, 'storageName');

            $this->assertSame([], array_values(array_intersect($names, Schema::getColumnListing((new $class)->getTable()))), "Fields of $class with the name of a column.");
            $this->assertSame($names, array_values(array_unique($names)), "$class has a field twice.");
            $this->assertSame($storageNames, array_values(array_unique($storageNames)), "$class stores two fields under one name.");
        }
    }

    public function test_columns_are_cast_to_their_type(): void
    {
        $wrong = [];

        foreach ($this->models() as $class) {
            $model = new $class;
            $columns = array_column(Schema::getColumns($model->getTable()), 'type_name', 'name');

            foreach ($columns as $column => $type) {
                if (array_key_exists($type, self::CASTS) && ! $this->isCast($model, $column, self::CASTS[$type])) {
                    $wrong[] = "$class: $column is $type";
                }
            }

            foreach (array_keys($model->getCasts()) as $column) {
                if (! isset($columns[$column])) {
                    $wrong[] = "$class: there is no column $column";
                }
            }
        }

        $this->assertSame([], $wrong);
    }

    /** Asks the database, which knows every table and key that a relation names. */
    public function test_relations_use_existing_columns(): void
    {
        $count = 0;

        foreach ($this->models() as $class) {
            foreach ($this->relations($class) as $relation) {
                if (! (new $class)->$relation() instanceof MorphTo) {
                    $class::query()->whereHas($relation)->first();
                    $count++;
                }
            }
        }

        $this->assertGreaterThan(200, $count);
    }

    /** PostgreSQL does not make them by itself. */
    public function test_every_foreign_key_has_an_index(): void
    {
        $missing = [];

        foreach ($this->tables() as $table) {
            $indexed = array_map(fn (array $index) => $index['columns'][0] ?? null, Schema::getIndexes($table));

            foreach (Schema::getForeignKeys($table) as $key) {
                if (! in_array($key['columns'][0], $indexed, true)) {
                    $missing[] = "$table.{$key['columns'][0]}";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_every_model_has_a_factory_that_makes_a_valid_one(): void
    {
        foreach (array_diff($this->models(), self::MODELS_WITHOUT_FACTORY) as $class) {
            $this->assertTrue(method_exists($class, 'factory'), "$class has no factory.");
            $created = $class::factory()->create();
            $found = $class::findOrFail($created->getKey());
            $this->assertTrue($created->is($found), $class);

            if (method_exists($class, 'fieldDefinitions')) {
                foreach (array_keys($class::fieldDefinitions()) as $field) {
                    $this->assertEquals($created->getAttribute($field), $found->getAttribute($field), "$class: $field");
                }
            }
        }
    }

    /** @return list<string> */
    private function tables(): array
    {
        return array_column(Schema::getTables(Schema::getCurrentSchemaName()), 'name');
    }

    /** @return list<class-string<EloquentModel>> */
    private function models(): array
    {
        return collect(['App\\Models\\' => app_path('Models'), 'Pkp\\Core\\Models\\' => Package::path('src/Models')])
            ->flatMap(fn (string $directory, string $namespace) => array_map(fn ($file) => $namespace.$file->getBasename('.php'), File::files($directory)))
            ->push(Galley::class)
            ->reject(fn (string $class) => $class === Model::class || $class === SettingRow::class)
            ->values()
            ->all();
    }

    /**
     * @param  class-string<EloquentModel>  $class
     * @return list<string>
     */
    private function relations(string $class): array
    {
        return collect((new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn (ReflectionMethod $method) => (str_starts_with($method->getFileName(), app_path()) || str_starts_with($method->getFileName(), Package::path('src')) || $method->class === Galley::class)
                && $method->getNumberOfParameters() === 0
                && $method->getReturnType() instanceof ReflectionNamedType
                && is_a($method->getReturnType()->getName(), Relation::class, true))
            // Rows of these are only read together with their model.
            ->reject(fn (ReflectionMethod $method) => in_array($method->name, ['settingRows', 'termRows'], true))
            ->map(fn (ReflectionMethod $method) => $method->name)
            // Those that the application adds, see JournalServiceProvider.
            ->merge(array_keys(new ReflectionProperty(EloquentModel::class, 'relationResolvers')->getValue()[$class] ?? []))
            ->values()
            ->all();
    }

    /** @param list<string>|null $accepted */
    private function isCast(EloquentModel $model, string $column, ?array $accepted): bool
    {
        // The dates that Eloquent sets are cast without being listed.
        $cast = in_array($column, $model->getDates(), true) ? 'datetime' : $model->getCasts()[$column] ?? null;

        return $cast !== null && ($accepted === null || in_array(strtok($cast, ':'), $accepted, true));
    }
}
