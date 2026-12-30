<?php

namespace Pkp\Core\Upgrade;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\Process;

/**
 * Takes a database of 3.3, 3.4 or 3.5 to the tables of 3.6, with the code of 3.6 itself. That is in the upgrade tools, a
 * download beside the release (packages/core/bin/upgrade-tools.sh). It cannot go on after it was interrupted.
 */
final class LegacyStep
{
    public const string CANNOT_GO_ON = 'It cannot go on from there. Put the backup into an empty database, put the files back, and run this again.';

    /** This table is there from the beginning of the step until its end, so a restored backup is without it. */
    private const string MARKER = 'unfinished_upgrade';

    private ?Process $process = null;

    public function __construct(private readonly Filesystem $files, private readonly ApplicationDefinition $application, private readonly StumblingBlocks $blocks, private readonly CharacterSet $characters) {}

    public static function isUnfinished(): bool
    {
        return Schema::hasTable(self::MARKER);
    }

    /**
     * Why it cannot begin.
     *
     * @param  string  $tools  the directory of the upgrade tools
     * @param  string  $old  the directory of the old installation
     */
    public function problem(string $tools, string $old): ?string
    {
        $collation = $this->characters->otherCollation();
        $version = is_file("$tools/dbscripts/xml/version.xml") ? $this->files->get("$tools/dbscripts/xml/version.xml") : '';

        return match (true) {
            ! str_contains($version, "<application>{$this->application->product()}</application>") || ! str_contains($version, '<release>'.Baseline::MADE_BY_TOOLS) => "There are no upgrade tools of {$this->application->name()} in $tools.",
            ! is_writable("$tools/cache") => "The directory $tools/cache is not writable.",
            ! is_readable("$old/config.inc.php") => "There is no config.inc.php in $old that can be read.",
            // Without this one it stops in the middle.
            preg_match('/^\s*base_url\s*=\s*\S/m', $this->files->get("$old/config.inc.php")) !== 1 => "The config.inc.php in $old is damaged or not that of an installation: it has no base_url.",
            ! function_exists('proc_open') => 'The step to 3.6 is a process of its own. Take proc_open out of disable_functions in the php.ini of the command line.',
            // A dump may not name it. Then the server that loads it chooses one, such as MariaDB since 11.5.
            $collation !== null => "The tables have the order of letters $collation, and the connection has another one. Write DB_COLLATION=$collation into .env.",
            default => null,
        };
    }

    /**
     * The directories of the configuration that have no files. Pictures and logs of usage that the step does not find are lost.
     *
     * @return list<string>
     */
    public function emptyDirectories(): array
    {
        return array_values(array_filter(
            [config('filesystems.disks.local.root'), config('filesystems.disks.public.root')],
            fn (string $directory) => $this->files->isEmptyDirectory($directory),
        ));
    }

    /**
     * @param  Closure(string): mixed  $say  gets a line for each thing that it does
     * @return ?string why it did not reach its end
     */
    public function run(string $tools, string $old, Closure $say): ?string
    {
        $log = storage_path('logs/upgrade-'.now()->format('Y-m-d-His').'.log');

        // It has settings of plugins, perhaps of another database or of the first try.
        $this->files->delete($this->files->allFiles("$tools/cache"));

        try {
            // It holds passwords, so nobody else may read it.
            $this->files->replace($this->config(), LegacyConfig::contents($this->files->get("$old/config.inc.php"), $tools), 0600);
            // For deleteForgottenConfig(). The lock ends with this process, whatever ends it.
            $inUse = fopen($this->config(), 'r');
            flock($inUse, LOCK_EX);
            $this->blocks->remove();
            Schema::create(self::MARKER, fn (Blueprint $table) => $table->dateTime('began_at')->useCurrent());

            $process = $this->runPhp($tools, ['tools/upgrade.php', 'upgrade'], $log, $say);

            // It says the version when it begins. Then it looks for what would stop it later, such as logs of usage that wait.
            if (! str_contains($process->getOutput(), '[version: ') || str_contains($process->getOutput(), '[A pre-flight check failed')) {
                Schema::drop(self::MARKER);

                return "The step to 3.6 cannot begin: {$this->reason($process)} All of its output is in $log. Correct this and run the command again.";
            }

            // It also ends with 0 after some errors.
            if (! str_contains($process->getOutput(), 'Successfully upgraded')) {
                return $this->stopped($process, $log);
            }

            $say('jobs');
            // It wants to read all works for its search. Afterwards the upgrade reads them for ours, in the same table.
            DB::table('jobs')->where('payload', 'like', '%UpdateSubmissionSearchJob%')->delete();

            // Some of its migrations leave work in the queue, which no later version can do. One run does not see the jobs
            // that others leave while it goes, nor those that wait for a second try.
            do {
                $process = $this->runPhp($tools, ['lib/pkp/tools/jobs.php', 'run'], $log, $say);

                if (! $process->isSuccessful()) {
                    return $this->stopped($process, $log);
                }

                $this->warnOfFailedJobs($process);
                Sleep::for(1)->second();
            } while (DB::table('jobs')->exists());
        } finally {
            $this->files->delete($this->config());
            isset($inUse) && fclose($inUse);
        }

        Schema::drop(self::MARKER);

        return null;
    }

    private function warnOfFailedJobs(Process $process): void
    {
        if (preg_match_all('/\] Failed: +(\S+)/', $process->getOutput(), $matches)) {
            Log::warning('Version 3.6 could not do these jobs: '.implode(', ', array_unique($matches[1])).'. The administration lists them with the reasons.');
        }
    }

    /** For a signal that ends the command: without this, the configuration would stay. */
    public function stop(): void
    {
        $this->process?->stop();
    }

    /** After a crash the configuration with the passwords is still there. One that is in use has a lock. */
    public function deleteForgottenConfig(): void
    {
        $file = $this->files->exists($this->config()) ? fopen($this->config(), 'r') : false;

        if ($file && flock($file, LOCK_EX | LOCK_NB)) {
            $this->files->delete($this->config());
        }
    }

    /** @param list<string> $command */
    private function runPhp(string $tools, array $command, string $log, Closure $say): Process
    {
        $this->process = new Process([PHP_BINARY, '-d', 'memory_limit=-1', ...$command], $tools, ['PKP_CONFIG_FILE' => $this->config()], timeout: null);

        try {
            $this->process->run(function (string $type, string $output) use ($log, $say) {
                $this->files->append($log, $output);
                // "2026-12-27 10:15:00 [migration: …]". The rest is for the log, such as the notes of three releases.
                preg_match_all('/^\d{4}-\d\d-\d\d [\d:]+ \[(.+)\]$/m', $output, $matches);
                array_map($say, $matches[1]);
            });
        } catch (ProcessSignaledException) {
            // Somebody stopped it, so its output does not say that it has finished.
        }

        return $this->process;
    }

    private function stopped(Process $process, string $log): string
    {
        return "The step to 3.6 stopped: {$this->reason($process)} All of its output is in $log. ".self::CANNOT_GO_ON;
    }

    /** Its own message, or that of PHP, without the lines below them. If it was stopped it says neither: then where it was. */
    private function reason(Process $process): string
    {
        $output = $process->getErrorOutput()."\n".$process->getOutput();
        $lines = array_filter(preg_split('/\R/', $output));

        return Str::limit(preg_match('/Upgrade failed: \K.+|(PHP )?Fatal error: .+/', $output, $match) === 1 ? $match[0] : (string) end($lines), 1000);
    }

    private function config(): string
    {
        return storage_path('app/upgrade-config.inc.php');
    }
}
