<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\CompareSchema;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Upgrade\Baseline;

/** Makes a new database look old, in one of its own, and lets the migrations repair it. The real old ones go through run.sh. */
final class OldDatabaseTest extends TestCase
{
    private string $connection;

    private string $database;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = config('database.default');
        $this->database = config("database.connections.$this->connection.database").'_old';

        DB::statement("drop database if exists $this->database");
        DB::statement("create database $this->database");
        config([
            'database.connections.old' => [...config("database.connections.$this->connection"), 'database' => $this->database],
            'database.default' => 'old',
        ]);
        $this->artisan('migrate');
    }

    protected function tearDown(): void
    {
        DB::purge('old');
        config(['database.default' => $this->connection]);
        DB::statement("drop database if exists $this->database");
        DB::disconnect();
        parent::tearDown();
    }

    public function test_it_becomes_like_a_new_one(): void
    {
        $new = CompareSchema::describe(DB::connection());
        $this->makeOld();
        $this->assertCount(15, CompareSchema::differences(CompareSchema::describe(DB::connection()), $new));

        $this->repair();
        $this->assertSame([], CompareSchema::differences(CompareSchema::describe(DB::connection()), $new));

        // MySQL cannot undo a migration that was interrupted, so each can run again.
        $this->repair();
        $this->assertSame([], CompareSchema::differences(CompareSchema::describe(DB::connection()), $new));
    }

    public function test_what_nobody_had_decided_stays_off(): void
    {
        $this->createSite();
        [$undecided, $decided] = [Context::factory()->create(), Context::factory()->create(['funders' => MetadataRequirement::Required])];
        $table = $undecided->getSettingsTable();
        DB::table($table)->where($undecided->getKeyName(), $undecided->id)->whereIn('setting_name', ['citations', 'funders', 'enableDois', 'notifyAllAuthors'])->delete();
        DB::table($table)->insert([$undecided->getKeyName() => $undecided->id, 'locale' => '', 'setting_name' => 'citations', 'setting_value' => '']);
        DB::table($table)->insert([$decided->getKeyName() => $decided->id, 'locale' => '', 'setting_name' => 'enableDois', 'setting_value' => '1']);
        DB::table('plugin_settings')->insert(['plugin_name' => 'webfeedplugin', 'context_id' => $decided->id, 'setting_name' => 'enabled', 'setting_value' => '1']);

        // An installation that began with version 4 has had the defaults all the time.
        $this->repair();
        $this->assertSame(MetadataRequirement::Requested, $undecided->refresh()->funders);

        $this->beginWithVersion3();
        $this->repair();

        $this->assertSame([MetadataRequirement::Off, MetadataRequirement::Off, false, false], [
            $undecided->refresh()->citations, $undecided->funders, $undecided->enable_dois, $undecided->notify_all_authors,
        ]);
        $this->assertSame([MetadataRequirement::Required, true], [$decided->refresh()->funders, $decided->enable_dois]);
        $this->assertFalse(Site::query()->firstOrFail()->rate_limit_enabled);
        $this->assertSame(['1'], DB::table('plugin_settings')->where(['plugin_name' => 'webfeedplugin', 'context_id' => $decided->id])->pluck('setting_value')->all());
    }

    public function test_drafts_have_not_been_submitted(): void
    {
        $this->createSite();
        $context = Context::factory()->create();
        [$draft, $submission] = array_map(
            fn (string $progress) => Submission::factory()->create(['context_id' => $context->id, 'submission_progress' => $progress, 'date_submitted' => '2026-01-05'])->id,
            ['start', ''],
        );

        $this->repair();

        $this->assertNull(Submission::findOrFail($draft)->date_submitted);
        $this->assertNotNull(Submission::findOrFail($submission)->date_submitted);
    }

    public function test_blocks_whose_plugin_was_off_stay_hidden(): void
    {
        $this->createSite();
        $chosen = ['browseblockplugin', 'languagetoggleblockplugin', 'WebFeedBlockPlugin', 'Opening-Hours'];
        [$one, $other] = Context::factory()->count(2)->create(['sidebar' => $chosen])->all();
        Site::current()->update(['sidebar' => ['browseblockplugin', 'languagetoggleblockplugin']]);
        $rows = [
            [$one->id, 'languagetoggleblockplugin', 'enabled', '1'], [$one->id, 'browseblockplugin', 'enabled', '0'], [$one->id, 'customblockmanagerplugin', 'blocks', '["opening-hours"]'],
            [$other->id, 'browseblockplugin', 'enabled', '1'], [$other->id, 'customblockmanagerplugin', 'blocks', '["opening-hours"]'], [$other->id, 'customblockmanagerplugin', 'enabled', '1'],
            [null, 'browseblockplugin', 'enabled', '1'],
        ];
        DB::table('plugin_settings')->insert(array_map(fn (array $row) => array_combine(['context_id', 'plugin_name', 'setting_name', 'setting_value'], $row), $rows));

        // Whoever began with version 4 never had these switches.
        $this->repair();
        $this->assertSame($chosen, $one->refresh()->sidebar);

        $this->beginWithVersion3();
        $this->repair();
        $this->assertSame(['languagetoggleblockplugin', 'webfeedblockplugin'], $one->refresh()->sidebar);
        $this->assertSame(['browseblockplugin', 'webfeedblockplugin', 'opening-hours'], $other->refresh()->sidebar);
        $this->assertSame(['browseblockplugin'], Site::query()->firstOrFail()->sidebar);
    }

    public function test_the_word_null_is_not_a_language(): void
    {
        if (DB::getDriverName() !== 'mariadb') {
            $this->markTestSkipped('The upgrade to 3.5 wrote it in MariaDB only.');
        }

        $this->createSite();
        $submission = Submission::factory()->create(['context_id' => Context::factory()->create()->id])->id;
        DB::statement("alter table submissions alter column locale set default 'NULL'");
        DB::table('submissions')->update(['locale' => 'NULL']);

        $this->repair();

        $this->assertNull(DB::table('submissions')->where('submission_id', $submission)->value('locale'));
        $this->assertSame('NULL', collect(Schema::getColumns('submissions'))->firstWhere('name', 'locale')['default']);
    }

    private function beginWithVersion3(): void
    {
        DB::table('migrations')->where('migration', 'like', '2026_01_01_%')->update(['batch' => Baseline::BEFORE_ANY_BATCH]);
    }

    /** Runs the migrations of this repair once more. */
    private function repair(): void
    {
        DB::table('migrations')->where('migration', 'like', '2026_02_10_%')->orWhere('migration', 'like', '2026_02_21_%')->delete();
        $this->artisan('migrate');
    }

    /** Some of each kind, as they are after an upgrade from 3.3. */
    private function makeOld(): void
    {
        $context = ApplicationDefinition::current()->context();

        Schema::table('publications', function (Blueprint $table) {
            $table->dateTime('created_at')->change();
            $table->string('locale', 14)->nullable();
        });
        Schema::table('email_templates_default_data', function (Blueprint $table) {
            $table->string('subject', 120)->change();
            $table->string('name', 255)->nullable()->change();
        });
        Schema::table('edit_tasks', fn (Blueprint $table) => $table->unsignedSmallInteger('status')->default(1));
        Schema::table('review_assignments', fn (Blueprint $table) => $table->dropColumn('request_resent'));

        // Beside each other, so that the stricter one decides.
        $this->replaceForeignKey('email_log', 'sender_id', function (Blueprint $table) {
            $table->foreign('sender_id', 'from_long_ago')->references('user_id')->on('users')->cascadeOnDelete();
            $table->foreign('sender_id', 'from_later')->references('user_id')->on('users')->nullOnDelete();
        });
        $this->replaceForeignKey('dois', 'context_id', fn (Blueprint $table) => $table->foreign('context_id')->references($context->key)->on($context->table));
        $this->replaceForeignKey('site', 'redirect_context_id');
        // Without the key nobody noticed that the context is gone.
        DB::table('site')->insert(['primary_locale' => 'en', 'redirect_context_id' => 99]);

        $this->replaceIndex('site', ['redirect_context_id']);
        $this->replaceIndex('category_settings', ['category_id']);
        $this->replaceIndex('invitations', ['status', 'context_id', 'user_id', 'type'], fn (Blueprint $table) => $table->index(['status', 'context_id', 'user_id']));
        $this->replaceIndex('event_log_settings', ['log_id', 'setting_name', 'locale'], fn (Blueprint $table) => $table->unique(['log_id', 'locale', 'setting_name'], 'event_log_settings_unique'));
    }

    private function replaceForeignKey(string $table, string $column, ?callable $by = null): void
    {
        $name = collect(Schema::getForeignKeys($table))->firstOrFail(fn (array $key) => $key['columns'] === [$column])['name'];
        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($name));
        $by && Schema::table($table, $by);
    }

    /** @param list<string> $columns */
    private function replaceIndex(string $table, array $columns, ?callable $by = null): void
    {
        $old = collect(Schema::getIndexes($table))->firstOrFail(fn (array $index) => $index['columns'] === $columns);
        Schema::table($table, fn (Blueprint $blueprint) => $old['unique'] ? $blueprint->dropUnique($old['name']) : $blueprint->dropIndex($old['name']));
        $by && Schema::table($table, $by);
    }
}
