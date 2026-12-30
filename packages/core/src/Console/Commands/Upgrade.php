<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Events\MessageLogged;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Installation\ApplicationVersion;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Installation\Requirements;
use Pkp\Core\Jobs\UpdateRorOrganizations;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Upgrade\Baseline;
use Pkp\Core\Upgrade\BaselineState;
use Pkp\Core\Upgrade\Census;
use Pkp\Core\Upgrade\CharacterSet;
use Pkp\Core\Upgrade\LegacyStep;
use Pkp\Core\Upgrade\OldContexts;
use Pkp\Core\Upgrade\OldPlugins;
use Pkp\Core\Upgrade\SettingsRepair;
use Pkp\Core\Upgrade\WaitingJobs;

/**
 * Upgrades the database in place. It can be run again at any time, also after it was interrupted.
 *
 * A database of 3.3, 3.4 or 3.5 goes to version 3.6 first, see LegacyStep; only this part cannot go on after an interruption.
 * One of 3.6 has the tables of the baseline already, so only the newer migrations run.
 */
final class Upgrade extends ApplicationCommand
{
    protected $signature = 'app:upgrade
        {--tools= : From 3.3, 3.4 or 3.5: the directory of the upgrade tools}
        {--old= : From 3.3, 3.4 or 3.5: the directory of the old installation, for its config.inc.php}
        {--force : Run without asking}
        {--discard-jobs : Go on although jobs wait in the queue. Those that this version cannot run are deleted}';

    protected $description = 'Upgrade the database to this version';

    public function __construct(private readonly ApplicationDefinition $application)
    {
        parent::__construct();
    }

    public function handle(Requirements $requirements, Baseline $baseline, LegacyStep $legacy, WaitingJobs $jobs, Census $census, ApplicationVersion $version, EmailTexts $emails, Dispatcher $events): int
    {
        $legacy->deleteForgottenConfig();
        $state = $baseline->state();

        if ($problem = $this->findProblem($requirements, $state, $legacy)) {
            $this->components->error($problem);

            return self::FAILURE;
        }

        $pending = $baseline->pending();
        $installed = InstalledVersion::current();

        // Without one, the first upgrade was interrupted. What waits then may be its own jobs.
        if (! $this->isQueueDone($jobs, $installed !== null && ($pending !== [] || ! $version->isRecorded()))) {
            return self::FAILURE;
        }

        if ($state === BaselineState::BeforeVersion36) {
            $this->report('There are no files in these directories (FILES_DIR and PUBLIC_FILES_DIR). Those of the old installation have to be there now, not later:', $legacy->emptyDirectories());
        }

        if ($pending !== [] && ! $this->option('force') && ! $this->confirm('This changes the database and files. Do you have a backup of both?')) {
            $this->components->warn('Nothing was changed. Without a terminal, --force says that there is a backup.');

            return self::FAILURE;
        }

        if ($pending !== []) {
            $census->begin(isAnew: $state !== BaselineState::Adopted);
        }

        // What a migration has changed and somebody has to look at is a warning in the log.
        $events->listen(fn (MessageLogged $entry) => $entry->level === 'warning' ? $this->components->warn($entry->message) : null);

        if ($state === BaselineState::BeforeVersion36 && ! $this->takeToVersion36($legacy)) {
            return self::FAILURE;
        }

        if ($state !== BaselineState::Adopted) {
            $this->components->info("Found a database of {$this->application->name()} 3.6.");
            $baseline->adopt();
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $emails->install(Site::current()->installed_locales ?? Site::current()->locales());

        if (InstalledVersion::current() === null && OldContexts::exist()) {
            $this->leaveVersion3();
        }

        $version->record();
        $this->call('optimize:clear', ['--except' => 'compiled']);
        // Workers go on with the old code until somebody tells them.
        $this->call('queue:restart');
        $this->report('These tables have fewer rows than before:', $census->finish());
        // Not before the migrations: it asks for contexts and settings as they are now.
        $this->report('These plugins do not work with this version. Their settings are kept, for the case that there is a new one with the same name:',
            $this->laravel->make(OldPlugins::class)->withoutSuccessor());
        $this->report('Their authors do not say that these plugins work with this version. Look for newer ones:', $this->untriedPlugins());

        if ($this->laravel->make(CharacterSet::class)->oldTables() !== []) {
            $this->components->warn('The tables of version 3 cannot store every character, such as emoji. When there is time for it, run php artisan '.self::named('database:utf8mb4').'.');
        }

        $this->components->info("{$this->application->name()} ".config('pkp.version').' is ready.');

        return self::SUCCESS;
    }

    private function takeToVersion36(LegacyStep $legacy): bool
    {
        $this->components->info("Taking the database to {$this->application->name()} 3.6. This can take a while. Do not interrupt it.");
        // Its configuration with the passwords is deleted, whatever happens.
        $this->trap(fn () => [SIGINT, SIGTERM, SIGHUP], $legacy->stop(...));
        $problem = $legacy->run($this->option('tools'), $this->option('old'), fn (string $line) => $this->line("  $line"));
        $this->untrap();

        if ($problem !== null) {
            $this->components->error($problem);

            return false;
        }

        return true;
    }

    /** What the first upgrade does besides, also if it was interrupted before. */
    private function leaveVersion3(): void
    {
        // Jobs of a first try, before the backup was restored, would keep the new ones out for an hour.
        $this->callSilently('cache:clear', ['--locks' => true]);
        $this->laravel->make(SettingsRepair::class)->repair();
        $this->report('These themes are not there any more. Readers see the default theme now:', $this->laravel->make(OldPlugins::class)->replaceThemes());
        // The index of version 3 has no keywords and subjects, and less of the files.
        $this->call(self::named('search:rebuild'));

        if (RorOrganization::query()->doesntExist() && ! config('pkp.sandbox')) {
            UpdateRorOrganizations::dispatch();
        }
    }

    /** @return list<string> */
    private function untriedPlugins(): array
    {
        $untried = array_filter($this->laravel->make(PluginManager::class)->all(), fn (Manifest $plugin) => ! $plugin->isTriedWith(config('pkp.version')));

        return array_values(array_map(fn (Manifest $plugin) => "$plugin->name $plugin->version", $untried));
    }

    private function findProblem(Requirements $requirements, BaselineState $state, LegacyStep $legacy): ?string
    {
        return match (true) {
            $this->laravel->configurationIsCached() => 'The configuration in the cache may be that of the last version. Run php artisan optimize:clear first.',
            ($missing = $requirements->missing()) !== [] => implode(' ', $missing),
            $state === BaselineState::Empty => 'Nothing is installed in this database. Run '.self::named('install').' instead.',
            $state === BaselineState::OtherApplication => "This is not the database of {$this->application->name()}.",
            $state === BaselineState::TooOld => "This database is not of {$this->application->name()} 3.3 to 3.6. Upgrade an older installation to 3.3 first, with the code of 3.3.",
            $state === BaselineState::Unfinished => 'The step to 3.6 has begun earlier and did not reach its end, see storage/logs/upgrade-….log. If it is not still running, it has stopped. '.LegacyStep::CANNOT_GO_ON,
            $state === BaselineState::BeforeVersion36 => $this->findProblemOfLegacyStep($legacy),
            default => null,
        };
    }

    private function findProblemOfLegacyStep(LegacyStep $legacy): ?string
    {
        if (blank($this->option('tools')) || blank($this->option('old'))) {
            return "This database is older than {$this->application->name()} 3.6. Unpack the upgrade tools, which are beside the release, outside of the document root."
                .' Then add --tools= with their directory and --old= with that of the old installation.';
        }

        return $legacy->problem($this->option('tools'), $this->option('old'));
    }

    private function isQueueDone(WaitingJobs $jobs, bool $isNewVersion): bool
    {
        // Between two versions the old one should do what it has begun. Otherwise only those count that nobody can do.
        $waiting = $isNewVersion ? $jobs->beforeUpgrade() : $jobs->lost();

        if ($waiting->isEmpty()) {
            return true;
        }

        if ($this->option('discard-jobs')) {
            $this->components->warn("Deleted {$jobs->deleteLost()} jobs that this version cannot run.");

            return true;
        }

        $this->components->error("{$waiting->count()} jobs are waiting in the queue. This version cannot run {$jobs->lost()->count()} of them.");
        $this->components->bulletList([
            'Let the old version finish them: put its code back and run "php artisan queue:work --stop-when-empty", for version 3 "php lib/pkp/tools/jobs.php run".',
            'Or run this with --discard-jobs, which deletes those that this version cannot run. Their emails are never sent.',
        ]);

        return false;
    }

    /** @param list<string> $lines */
    private function report(string $title, array $lines): void
    {
        if ($lines !== []) {
            $this->components->warn($title);
            $this->components->bulletList($lines);
        }
    }
}
