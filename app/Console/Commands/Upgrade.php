<?php

namespace App\Console\Commands;

use App\Installation\ApplicationVersion;
use App\Installation\EmailTexts;
use App\Installation\Requirements;
use App\Models\InstalledVersion;
use App\Models\Site;
use App\Upgrade\OldPlugins;
use Illuminate\Console\Command;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrades the database in place. It can be run again at any time, also after
 * it was interrupted.
 *
 * A database from OJS 3.6 already has the baseline tables but no record of
 * migrations. The baseline is then marked as done and only the newer
 * migrations run. Older versions upgrade to 3.6 first.
 */
final class Upgrade extends Command
{
    private const string BASELINE_PREFIX = '2026_01_01_';

    protected $signature = 'ojs:upgrade
        {--force : Run without asking}
        {--discard-jobs : Delete the jobs that are waiting in the queue}';

    protected $description = 'Upgrade the OJS database to this version';

    public function handle(Requirements $requirements, Migrator $migrator, ApplicationVersion $version, EmailTexts $emails): int
    {
        if ($this->laravel->configurationIsCached()) {
            $this->components->error('The configuration in the cache may be that of the last version. Run php artisan optimize:clear first.');

            return self::FAILURE;
        }

        if ($missing = $requirements->missing()) {
            $this->components->error(implode(' ', $missing));

            return self::FAILURE;
        }

        $isAdopted = Schema::hasTable('migrations') && DB::table('migrations')->exists();

        if (! $isAdopted && ! Schema::hasTable('versions')) {
            $this->components->error('This database has no OJS installation. Run ojs:install instead.');

            return self::FAILURE;
        }

        if (! $isAdopted && ! $this->isVersion36()) {
            $this->components->error('Only OJS 3.6 can be upgraded directly. Upgrade this installation to 3.6 first.');

            return self::FAILURE;
        }

        $pending = $this->pending($migrator, $isAdopted);

        if ($pending !== [] && ! $this->hasNoJobs()) {
            return self::FAILURE;
        }

        if ($pending !== [] && ! $this->option('force') && ! $this->confirm('This changes the database. Do you have a backup?')) {
            $this->components->warn('Nothing was changed. Without a terminal, --force says that there is a backup.');

            return self::FAILURE;
        }

        if (! $isAdopted) {
            $this->adopt($migrator);
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $emails->install(Site::current()->installed_locales ?? Site::current()->locales());

        if (InstalledVersion::current()?->major < 4) {
            // Jobs of a first try, before the backup was restored, would keep the new ones out for an hour.
            $this->callSilently('cache:clear', ['--locks' => true]);
            // The index of version 3 has no keywords and subjects, and less of the files.
            $this->call('ojs:search:rebuild');
        }

        $version->record();
        $this->call('optimize:clear', ['--except' => 'compiled']);
        // Workers go on with the old code until somebody tells them.
        $this->call('queue:restart');
        $this->reportOldPlugins();
        $this->components->info('OJS '.config('ojs.version').' is ready.');

        return self::SUCCESS;
    }

    /** What was switched on and does nothing any more. */
    private function reportOldPlugins(): void
    {
        // Not before the migrations: it asks for journals and settings as they are now.
        $missing = $this->laravel->make(OldPlugins::class)->withoutSuccessor();

        if ($missing !== []) {
            $this->components->warn('These plugins do not work with this version. Their settings are kept, for the case that there is a new one with the same name:');
            $this->components->bulletList($missing);
        }
    }

    private function isVersion36(): bool
    {
        return DB::table('versions')
            ->where(['product_type' => 'core', 'current' => 1, 'major' => 3, 'minor' => 6])
            ->exists();
    }

    /** @return list<string> migrations that have not run */
    private function pending(Migrator $migrator, bool $isAdopted): array
    {
        $done = $isAdopted ? $migrator->getRepository()->getRan() : $this->baseline($migrator);

        return array_values(array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $done));
    }

    /** @return list<string> */
    private function baseline(Migrator $migrator): array
    {
        return array_values(array_filter(
            array_keys($migrator->getMigrationFiles(database_path('migrations'))),
            fn (string $name) => str_starts_with($name, self::BASELINE_PREFIX),
        ));
    }

    /** Jobs of another version have other classes and data. Afterwards nothing could run them. */
    private function hasNoJobs(): bool
    {
        $count = DB::table('jobs')->count();

        if ($count > 0 && $this->option('discard-jobs')) {
            DB::table('jobs')->delete();
            $this->components->warn("Deleted $count jobs from the queue.");

            return true;
        }

        if ($count > 0) {
            $this->components->error("$count jobs are waiting in the queue. Let the old version finish them first, for example with "
                .'"php lib/pkp/tools/jobs.php run" for OJS 3.6 or "php artisan queue:work --stop-when-empty". Or run this with --discard-jobs.');
        }

        return $count === 0;
    }

    private function adopt(Migrator $migrator): void
    {
        $this->components->info('Found an OJS 3.6 database.');

        // Written in another format. Everybody signs in again.
        DB::table('sessions')->delete();

        $repository = $migrator->getRepository();

        if (! $repository->repositoryExists()) {
            $repository->createRepository();
        }

        // In one statement, so that there is all of it or nothing.
        DB::table('migrations')->insert(array_map(
            fn (string $name) => ['migration' => $name, 'batch' => 1],
            $this->baseline($migrator),
        ));
    }
}
