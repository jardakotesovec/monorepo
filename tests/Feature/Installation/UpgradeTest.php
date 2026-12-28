<?php

namespace Tests\Feature\Installation;

use App\Models\InstalledVersion;
use App\Models\Journal;
use App\Models\Site;
use App\Plugins\PluginManager;
use App\Website\CustomPage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** With a database of its own that has only the tables of OJS 3.6. */
final class UpgradeTest extends TestCase
{
    private string $connection;

    private string $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = config('database.default');
        $this->database = config("database.connections.$this->connection.database").'_upgrade';

        DB::statement("drop database if exists $this->database");
        DB::statement("create database $this->database");
        config([
            'database.connections.upgrade' => [...config("database.connections.$this->connection"), 'database' => $this->database],
            'database.default' => 'upgrade',
        ]);

        $this->artisan('migrate', ['--path' => array_map(
            fn (string $file) => 'database/migrations/'.basename($file),
            glob(database_path('migrations/2026_01_01_*.php')),
        )]);
        Schema::drop('migrations');
        $this->fill();
    }

    protected function tearDown(): void
    {
        DB::purge('upgrade');
        config(['database.default' => $this->connection]);
        DB::statement("drop database if exists $this->database");
        DB::disconnect();
        parent::tearDown();
    }

    public function test_it_upgrades_a_database_of_36(): void
    {
        $this->artisan('ojs:upgrade --force')->assertSuccessful()->expectsOutputToContain('0 submissions to read');

        $this->assertSame('4.0.0.0', InstalledVersion::current()->number());
        $this->assertSame(1, InstalledVersion::query()->ofApplication()->where('current', true)->count());
        $this->assertTrue(Schema::hasTable('scheduled_tasks'));
        $this->assertDatabaseEmpty('sessions');
        $this->assertSame('Our site', Site::current()->title->in('en'));
        $this->assertTrue(DB::table('email_templates_default_data')->where('locale', 'fr_CA')->exists());

        $journals = Journal::query()->orderBy('journal_id')->get();
        $this->assertSame(['off', 'submittingAuthor', 'off'], $journals->pluck('submission_acknowledgement')->all());
        $this->assertSame('Physics', $journals[0]->name->in('en'));

        // Once more changes nothing.
        $versions = InstalledVersion::query()->count();
        $migrations = DB::table('migrations')->count();
        $this->artisan('ojs:upgrade --force')->assertSuccessful()->doesntExpectOutputToContain('submissions to read');
        $this->assertSame([$versions, $migrations], [InstalledVersion::query()->count(), DB::table('migrations')->count()]);
    }

    public function test_it_refuses_while_jobs_are_waiting(): void
    {
        DB::table('jobs')->insert(['queue' => 'queue', 'payload' => '{}', 'attempts' => 0, 'available_at' => 1, 'created_at' => 1]);

        $this->artisan('ojs:upgrade --force')->assertFailed()->expectsOutputToContain('1 jobs are waiting');
        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertDatabaseCount('sessions', 1);

        $this->artisan('ojs:upgrade --force --discard-jobs')->assertSuccessful();
        $this->assertDatabaseEmpty('jobs');
    }

    public function test_it_asks_for_a_backup(): void
    {
        $this->artisan('ojs:upgrade')->expectsConfirmation('This changes the database. Do you have a backup?')->assertFailed()->expectsOutputToContain('Nothing was changed');
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    public function test_it_refuses_other_databases(): void
    {
        DB::table('versions')->update(['minor' => 5]);
        $this->artisan('ojs:upgrade --force')->assertFailed()->expectsOutputToContain('3.6');

        Schema::drop('versions');
        $this->artisan('ojs:upgrade --force')->assertFailed()->expectsOutputToContain('ojs:install');
    }

    public function test_the_pages_of_the_static_pages_plugin_become_custom_pages(): void
    {
        Schema::create('static_pages', function (Blueprint $table) {
            $table->bigInteger('static_page_id')->autoIncrement();
            $table->string('path');
            $table->bigInteger('context_id');
        });
        Schema::create('static_page_settings', function (Blueprint $table) {
            $table->bigInteger('static_page_id');
            $table->string('locale', 14)->default('');
            $table->string('setting_name');
            $table->longText('setting_value')->nullable();
            $table->string('setting_type', 6);
        });
        [$physics, $chemistry] = DB::table('journals')->orderBy('journal_id')->pluck('journal_id');
        foreach ([$physics => '1', $chemistry => '0'] as $journal => $enabled) {
            DB::table('plugin_settings')->insert(['plugin_name' => 'staticpagesplugin', 'context_id' => $journal, 'setting_name' => 'enabled', 'setting_value' => $enabled, 'setting_type' => 'bool']);
        }
        foreach ([[$physics, 'fees', 'Fees'], [$physics, 'taken', 'Second'], [$chemistry, 'fees', 'Hidden']] as $index => [$journal, $path, $title]) {
            DB::table('static_pages')->insert(['static_page_id' => $index + 1, 'context_id' => $journal, 'path' => $path]);
            foreach (['title' => $title, 'content' => "<p>$title</p>"] as $name => $value) {
                DB::table('static_page_settings')->insert(['static_page_id' => $index + 1, 'locale' => 'en', 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string']);
            }
        }
        DB::table('navigation_menu_items')->insert(['context_id' => $physics, 'type' => 'NMI_TYPE_CUSTOM', 'path' => 'taken']);

        $this->artisan('ojs:upgrade --force')->assertSuccessful();

        $page = CustomPage::at('fees', Journal::findOrFail($physics));
        $this->assertSame(['Fees', '<p>Fees</p>'], [$page?->title, $page?->content]);
        $this->assertNull(CustomPage::at('fees', Journal::findOrFail($chemistry)));
        $this->assertSame(1, DB::table('navigation_menu_items')->where('context_id', $physics)->where('path', 'taken')->count());
    }

    public function test_plugins_are_on_and_off_as_before(): void
    {
        [$physics, $chemistry] = DB::table('journals')->orderBy('journal_id')->pluck('journal_id');
        $store = fn (string $plugin, ?int $journal, array $settings) => array_map(fn (string $name, string $value) => DB::table('plugin_settings')->insert([
            'plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string',
        ]), array_keys($settings), $settings);
        $install = fn (string $type, string $product, string $class) => DB::table('versions')->insert([
            'major' => 1, 'date_installed' => '2026-01-05', 'current' => 1, 'product_type' => "plugins.$type", 'product' => $product, 'product_class_name' => $class,
        ]);

        $store('googleanalyticsplugin', $physics, ['enabled' => '1', 'googleAnalyticsSiteId' => 'G-1']);
        $store('pflplugin', $physics, ['enabled' => '1', 'includeDoaj' => '1', 'dateStart' => '2024-01-01']);
        $store('pflplugin', $chemistry, ['enabled' => '0']);
        $store('webfeedplugin', $physics, ['enabled' => '1']);
        $store('webfeedplugin', $chemistry, ['enabled' => '0']);
        $store('recommendbyauthorplugin', null, ['enabled' => '1']);
        $store('tinymceplugin', $physics, ['enabled' => '1']);
        $store('customblockmanagerplugin', $physics, ['enabled' => '1', 'blocks' => '["Sponsors"]']);
        $store('sponsors', $physics, ['enabled' => '1']);
        $store('lensgalleyplugin', $physics, ['enabled' => '1']);
        $store('lensgalleyplugin', $chemistry, ['enabled' => '1']);
        $store('defaultthemeplugin', $physics, ['enabled' => '1']);
        $store('unusedplugin', $physics, ['enabled' => '0']);
        $install('generic', 'lensGalley', 'LensGalleyPlugin');
        $install('themes', 'default', 'DefaultThemePlugin');
        $install('reports', 'counter', '');
        $install('reports', 'ownReport', 'OwnReportPlugin');
        DB::table('journal_settings')->insert(['journal_id' => $physics, 'locale' => '', 'setting_name' => 'themePluginPath', 'setting_value' => 'default']);

        $this->artisan('ojs:upgrade --force')->assertSuccessful()
            ->expectsOutputToContain('lensGalley: chemistry, physics')
            ->expectsOutputToContain('ownReport: installed for all journals')
            ->expectsOutputToContain('the theme default, readers see Eidos now: physics')
            ->doesntExpectOutputToContain('sponsors')->doesntExpectOutputToContain('tinymce')->doesntExpectOutputToContain('unused')
            ->doesntExpectOutputToContain('counter')->doesntExpectOutputToContain('google')->doesntExpectOutputToContain('DefaultTheme');

        $plugins = app(PluginManager::class);
        $isOn = fn (string $plugin) => array_map(fn (int $journal) => $plugins->isActive($plugin, Journal::findOrFail($journal)), [$physics, $chemistry]);
        $this->assertSame([[true, false], [true, false], [true, false]], array_map($isOn, ['google-analytics', 'publication-facts-label', 'web-feed']));
        $this->assertSame([[true, true], [false, false]], array_map($isOn, ['recommend-by-author', 'recommend-by-similarity']));
        // Nobody had switched it on. The reports had no switch.
        $this->assertSame([[false, false], [true, true]], array_map($isOn, ['citation-styles', 'articles-report']));
        $this->assertSame('G-1', $plugins->settings('google-analytics', $physics)->get('google_analytics_site_id'));
        $this->assertSame([true, '2024-01-01'], [
            $plugins->settings('publication-facts-label', $physics)->get('include_doaj'), $plugins->settings('publication-facts-label', $physics)->get('start_date')->toDateString(),
        ]);

        // What a manager changes afterwards stays.
        $plugins->settings('recommend-by-author', $physics)->setEnabled(false);
        $this->artisan('ojs:upgrade --force')->assertSuccessful();
        $this->assertSame('0', DB::table('plugin_settings')->where(['plugin_name' => 'recommendbyauthorplugin', 'context_id' => $physics, 'setting_name' => 'enabled'])->value('setting_value'));
    }

    private function fill(): void
    {
        DB::table('versions')->insert([
            'major' => 3, 'minor' => 6, 'revision' => 0, 'build' => 0, 'date_installed' => '2026-01-05', 'current' => 1,
            'product_type' => 'core', 'product' => 'ojs2', 'product_class_name' => '', 'lazy_load' => 0, 'sitewide' => 1,
        ]);
        DB::table('site')->insert([
            'primary_locale' => 'en', 'min_password_length' => 6,
            'installed_locales' => '["en","fr_CA"]', 'supported_locales' => '["en","fr_CA"]',
        ]);
        DB::table('site_settings')->insert(['setting_name' => 'title', 'locale' => 'en', 'setting_value' => 'Our site']);
        DB::table('sessions')->insert(['id' => 'old', 'last_activity' => 1, 'payload' => 'x']);

        foreach (['physics' => null, 'chemistry' => 'submittingAuthor', 'biology' => ''] as $path => $acknowledgement) {
            DB::table('journals')->insert(['path' => $path, 'seq' => 1, 'primary_locale' => 'en', 'enabled' => 1]);
            $id = DB::table('journals')->where('path', $path)->value('journal_id');
            DB::table('journal_settings')->insert(['journal_id' => $id, 'locale' => 'en', 'setting_name' => 'name', 'setting_value' => ucfirst($path)]);

            if ($acknowledgement !== null) {
                DB::table('journal_settings')->insert(['journal_id' => $id, 'locale' => '', 'setting_name' => 'submissionAcknowledgement', 'setting_value' => $acknowledgement]);
            }
        }
    }
}
