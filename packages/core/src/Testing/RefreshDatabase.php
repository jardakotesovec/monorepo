<?php

namespace Pkp\Core\Testing;

use Illuminate\Foundation\Testing\RefreshDatabase as BaseRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Package;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;

/**
 * Laravel's trait, but the tables are created anew only after a migration has
 * changed. Every test runs in a transaction, so they are empty anyway.
 *
 * On PostgreSQL one process at a time: dropping all tables in several databases
 * at once needs more locks than it offers by default.
 */
trait RefreshDatabase
{
    use BaseRefreshDatabase;

    protected function migrateDatabases(): void
    {
        // The same tables for every test, also for one that has other plugins.
        $plugins = PluginManager::ofInstallation(app(), Package::path('../plugins/tests'));
        $directories = array_map(fn (Manifest $plugin) => $plugin->path('database/migrations'), $plugins->all());
        array_map(app('migrator')->path(...), array_filter($directories, is_dir(...)));
        $files = array_merge(...array_map(fn (string $path) => glob("$path/*.php"), [database_path('migrations'), ...app('migrator')->paths()]));
        $fingerprint = md5(implode('', array_map(md5_file(...), $files)));
        $marker = storage_path('framework/testing/'.DB::getDriverName().'-'.DB::getDatabaseName().'.schema');
        $lock = DB::getDriverName() === 'pgsql' ? fopen(storage_path('framework/testing/migrate.lock'), 'c') : null;
        $lock && flock($lock, LOCK_EX);

        try {
            $isCurrent = is_file($marker) && file_get_contents($marker) === $fingerprint;
            @unlink($marker);

            $isCurrent
                ? $this->artisan('migrate')
                : $this->artisan('migrate:fresh', $this->migrateFreshUsing());

            file_put_contents($marker, $fingerprint);
        } finally {
            $lock && flock($lock, LOCK_UN);
        }
    }
}
