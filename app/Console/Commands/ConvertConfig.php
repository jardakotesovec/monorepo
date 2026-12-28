<?php

namespace App\Console\Commands;

use App\Upgrade\ConfigConverter;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class ConvertConfig extends Command
{
    protected $signature = 'ojs:config:convert
        {config=config.inc.php : The configuration file of OJS 3.6}
        {--output=.env : The file to write}
        {--force : Replace the file if it exists}';

    protected $description = 'Write a .env file from the config.inc.php of OJS 3.6';

    public function handle(Filesystem $files): int
    {
        $source = realpath($this->argument('config'));
        $target = $this->option('output');

        if ($source === false) {
            $this->error("There is no file {$this->argument('config')}.");

            return self::FAILURE;
        }

        if ($files->exists($target) && ! $this->option('force')) {
            $this->error("$target exists. Use --force to replace it, or --output to write another file.");

            return self::FAILURE;
        }

        $converter = new ConfigConverter($files->get($source), dirname($source));

        // It holds passwords, so nobody else may read it, not even for a moment.
        $files->replace($target, $converter->toEnv(), 0600);
        $this->info("Wrote $target.");

        if ($notNeeded = $converter->notNeeded()) {
            $this->newLine();
            $this->line('No longer needed:');
            $this->list($notNeeded);
        }

        if ($toCheck = $converter->toCheck()) {
            $this->newLine();
            $this->warn('Please check:');
            $this->list($toCheck);
        }

        return self::SUCCESS;
    }

    /** @param array<string, string> $settings the reason by name */
    private function list(array $settings): void
    {
        foreach ($settings as $name => $reason) {
            $this->components->twoColumnDetail($name, $reason);
        }
    }
}
