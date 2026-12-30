<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SettingRow;
use Pkp\Core\Models\Submission;
use Pkp\Core\Package;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\ChecksPages;
use Pkp\Core\Testing\CompareSchema;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Throwable;

/**
 * Checks a database that began with version 3. It is not one of the tests of the application: run.sh calls it, with the
 * upgraded database in DB_DATABASE and a new one in INSTALLED. What it writes is rolled back.
 */
final class UpgradedDatabase extends TestCase
{
    use ChecksPages;
    use DatabaseTransactions;

    /** Tables that only Laravel and Sanctum read. */
    private const array OF_THE_FRAMEWORK = ['job_batches', 'migrations', 'password_reset_tokens', 'personal_access_tokens'];

    /** Those of version 3, which have no table of settings by the name of a model. Plugins have a test of their own. */
    private const array SETTINGS_WITHOUT_FIELDS = ['filter_settings', 'navigation_menu_item_assignment_settings', 'notification_subscription_settings', 'plugin_settings'];

    public function test_it_has_the_tables_of_a_new_one(): void
    {
        $installed = (string) getenv('INSTALLED');
        config(['database.connections.installed' => [...DB::connection()->getConfig(), 'name' => 'installed', 'database' => $installed]]);

        $this->assertSame([], CompareSchema::differences(CompareSchema::describe(DB::connection()), CompareSchema::describe(DB::connection('installed'))));
    }

    public function test_every_row_can_be_read(): void
    {
        // Here everything is read, one by one.
        Model::preventLazyLoading(false);
        $unreadable = [];
        $count = 0;

        foreach ($this->models() as $class) {
            $fields = method_exists($class, 'fields') ? array_keys(app(FieldRegistry::class)->for($class)) : [];

            foreach ($class::query()->lazyById() as $row) {
                /** @var Model $row */
                $count++;

                foreach ([...array_keys($row->getAttributes()), ...$fields] as $name) {
                    try {
                        $row->getAttribute($name);
                    } catch (Throwable $exception) {
                        $unreadable[] = "$class $name: {$exception->getMessage()}";
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($unreadable)));
        $this->assertGreaterThan(500, $count);
    }

    public function test_everything_is_read_or_not_needed(): void
    {
        $notNeeded = require __DIR__.'/not-needed.php';
        $names = [];
        $unread = [];

        foreach ($this->models() as $class) {
            $model = new $class;
            $names[$model->getTable()] ??= [];

            if (method_exists($class, 'fields') && method_exists($model, 'getSettingsTable')) {
                $fields = array_map(fn (Field $field) => $field->storageName, app(FieldRegistry::class)->for($class));
                $names[$model->getSettingsTable()] = [...$names[$model->getSettingsTable()] ?? [], ...array_values($fields)];
            }
        }

        $context = new Context()->getSettingsTable();
        // Many are only counted, joined or filled.
        $code = '';

        foreach (Finder::create()->files()->name('*.php')->in([Package::path('src'), app_path()]) as $file) {
            $code .= $file->getContents();
        }

        foreach (DB::connection()->getSchemaBuilder()->getTableListing(DB::connection()->getSchemaBuilder()->getCurrentSchemaName(), false) as $table) {
            // The names of those for one visit are put together, see UsageCounter.
            $isRead = isset($names[$table]) || str_ends_with($table, '_temporary_records') || preg_match("/['\"]{$table}['\"]/", $code) === 1;

            if (! $isRead && ! isset($notNeeded['tables'][$table]) && ! in_array($table, [...self::OF_THE_FRAMEWORK, ...CompareSchema::LEFT_BEHIND], true)) {
                $unread[] = $table;
            }

            if (str_ends_with($table, '_settings') && ! in_array($table, [...self::SETTINGS_WITHOUT_FIELDS, ...CompareSchema::LEFT_BEHIND], true)) {
                $reasons = $notNeeded['settings'][$table === $context ? '*' : $table] ?? [];
                $known = [...$names[$table] ?? [], ...array_keys($reasons)];
                $unread = [...$unread, ...DB::table($table)->distinct()->whereNotIn('setting_name', $known)->pluck('setting_name')->map(fn (string $name) => "$table.$name")];
            }
        }

        $this->assertSame([], $unread);
    }

    public function test_settings_of_plugins_are_read_or_not_needed(): void
    {
        $plugins = app(PluginManager::class);
        $context = Context::query()->firstOrFail();
        $read = array_fill_keys(DefaultText::data('old_plugins')['replaced'], []);
        $notNeeded = (require __DIR__.'/not-needed.php')['plugins'];
        $unread = [];

        foreach ($plugins->all() as $plugin) {
            $read[$plugin->settingsName] = array_map(fn (Field $field) => $field->storageName, array_values($plugins->fieldsOf($plugin, $context)));
        }

        foreach (DB::table('plugin_settings')->where('setting_name', '<>', 'enabled')->distinct()->get(['plugin_name', 'setting_name']) as $row) {
            $plugin = Str::lower($row->plugin_name);

            // The upgrade names those that nothing replaces. Their settings wait for a successor.
            if (isset($read[$plugin]) && ! in_array($row->setting_name, $read[$plugin], true) && ! isset($notNeeded[$plugin][$row->setting_name]) && ! isset($notNeeded['*'][$row->setting_name])) {
                $unread[] = "$plugin.$row->setting_name";
            }
        }

        $this->assertSame([], $unread);
    }

    public function test_no_page_fails(): void
    {
        $pages = $this->visitWebsite(6);

        $this->assertSame([], array_filter($pages, fn (int $status) => $status >= 500));
        $this->assertGreaterThan(30, count($pages));
    }

    public function test_the_editorial_pages_get_what_they_ask_for(): void
    {
        $answers = $this->askApi();

        $this->assertSame([], array_filter($answers, fn (int $status) => $status >= 500));
        $this->assertGreaterThan(100, count($answers));
    }

    public function test_the_options_of_the_theme_are_read(): void
    {
        $theme = app(Themes::class)->of(Context::query()->firstOrFail());

        $this->assertSame('default', $theme->manifest->name);
        $this->assertNotContains(null, $theme->options());
    }

    public function test_an_author_can_submit(): void
    {
        $context = Context::query()->firstOrFail();
        $this->actingAs($this->userWithRole(Role::Author, $context), 'web');

        $options = $this->getJson($this->apiOf($context, 'submissionOptions'))->assertOk()->json('data');
        $id = $this->postJson($this->apiOf($context, 'submissions'), [
            'locale' => $context->primary_locale,
            'title' => [$context->primary_locale => 'On moss'],
            'sectionId' => $options['sections'][0]['id'] ?? null,
            'submissionRequirements' => true,
            'privacyConsent' => true,
            // Only a press asks for it, and the others refuse what they do not know.
            ...config('pkp.app') === 'omp' ? ['workType' => 'monograph'] : [],
        ])->assertCreated()->json('data.id');

        $this->assertTrue(Submission::findOrFail($id)->currentPublication->created_at->isCurrentHour());
    }

    public function test_an_editor_can_make_a_new_version(): void
    {
        $version = Publication::query()->whereNotNull('date_published')->whereHas('submission', fn ($query) => $query->whereColumn('submissions.current_publication_id', 'publications.publication_id'))->firstOrFail();
        $context = $version->submission->context;
        $this->actingAs($this->userWithRole(Role::Manager, $context), 'web');

        $this->postJson($this->apiOf($context, "submissions/$version->submission_id/publications/$version->id/versions"), ['isMinor' => true])
            ->assertCreated()->assertJsonPath('data.status', 'queued');
    }

    /** @return iterable<class-string<Model>> those of the core and of the application */
    private function models(): iterable
    {
        // Whoever takes payments says for what, see PaymentKind. The others have no tables for them.
        $without = isset(ApplicationDefinition::current()->casts()[OpenPayment::class]) ? [] : [OpenPayment::class, CompletedPayment::class];

        // A server has no models of its own, and galleys are in a package.
        $representation = ApplicationDefinition::current()->representation();

        if (! str_starts_with($representation, 'App\\')) {
            yield $representation;
        }

        foreach (array_filter(['Pkp\\Core\\Models\\' => Package::path('src/Models'), 'App\\Models\\' => app_path('Models')], is_dir(...)) as $namespace => $directory) {
            foreach (Finder::create()->files()->name('*.php')->depth(0)->in($directory) as $file) {
                $class = new ReflectionClass($namespace.$file->getBasename('.php'));

                // A pivot has no key of its own, and a row of settings no table of its own.
                if (! $class->isAbstract() && $class->isSubclassOf(Model::class) && ! $class->isSubclassOf(Pivot::class) && ! in_array($class->name, [SettingRow::class, ...$without], true)) {
                    yield $class->name;
                }
            }
        }
    }
}
