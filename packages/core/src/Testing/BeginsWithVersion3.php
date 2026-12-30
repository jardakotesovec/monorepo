<?php

namespace Pkp\Core\Testing;

use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\ParallelTesting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Package;

/**
 * For tests of the upgrade: a database of its own that has only the tables of version 3.6, with a site and the contexts
 * "biology", "chemistry" and "physics". The real old ones go through tests/upgrade/run.sh.
 */
trait BeginsWithVersion3
{
    private string $usualConnection;

    private string $oldDatabase;

    protected function setUpBeginsWithVersion3(): void
    {
        $this->usualConnection = config('database.default');
        // Laravel gives each process a database only for tests with RefreshDatabase.
        $this->oldDatabase = config("database.connections.$this->usualConnection.database").'_upgrade'.ParallelTesting::token();

        DB::statement("drop database if exists $this->oldDatabase");
        DB::statement("create database $this->oldDatabase");
        config([
            'database.connections.upgrade' => [...config("database.connections.$this->usualConnection"), 'database' => $this->oldDatabase],
            'database.default' => 'upgrade',
            'queue.connections.database.connection' => 'upgrade',
        ]);

        $this->artisan('migrate', ['--realpath' => true, '--path' => [
            ...glob(Package::path('database/migrations/2026_01_01_*.php')),
            ...glob(database_path('migrations/2026_01_01_*.php')),
        ]]);
        Schema::drop('migrations');
        $this->fillOldDatabase();
        // It asks another server.
        Bus::fake([UpdateRorOrganizations::class]);
    }

    protected function tearDownBeginsWithVersion3(): void
    {
        DB::purge('upgrade');
        config(['database.default' => $this->usualConnection]);
        DB::statement("drop database if exists $this->oldDatabase");
        DB::disconnect();
    }

    private function fillOldDatabase(): void
    {
        DB::table('versions')->insert([
            'major' => 3, 'minor' => 6, 'revision' => 0, 'build' => 0, 'date_installed' => '2026-01-05', 'current' => 1,
            'product_type' => 'core', 'product' => ApplicationDefinition::current()->product(), 'product_class_name' => '', 'lazy_load' => 0, 'sitewide' => 1,
        ]);
        DB::table('site')->insert([
            'primary_locale' => 'en', 'min_password_length' => 6,
            'installed_locales' => '["en","fr_CA"]', 'supported_locales' => '["en","fr_CA"]',
        ]);
        DB::table('site_settings')->insert(['setting_name' => 'title', 'locale' => 'en', 'setting_value' => 'Our site']);
        DB::table('sessions')->insert(['id' => 'old', 'last_activity' => 1, 'payload' => 'x']);

        foreach (['physics' => null, 'chemistry' => 'submittingAuthor', 'biology' => ''] as $path => $acknowledgement) {
            $context = ApplicationDefinition::current()->context();
            DB::table($context->table)->insert(['path' => $path, 'seq' => 1, 'primary_locale' => 'en', 'enabled' => 1]);
            $this->storeOldSetting($path, 'name', ucfirst($path), 'en');
            $acknowledgement === null || $this->storeOldSetting($path, 'submissionAcknowledgement', $acknowledgement);
        }
    }

    protected function idOfOld(string $path): int
    {
        $context = ApplicationDefinition::current()->context();

        return DB::table($context->table)->where('path', $path)->value($context->key);
    }

    /** As version 3 has it in its table. */
    protected function storeOldSetting(string $path, string $name, string $value, string $locale = ''): void
    {
        $context = ApplicationDefinition::current()->context();
        DB::table(Str::singular($context->table).'_settings')->insert([
            $context->key => $this->idOfOld($path), 'locale' => $locale, 'setting_name' => $name, 'setting_value' => $value,
        ]);
    }
}
