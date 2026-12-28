<?php

namespace App\Console\Commands;

use App\Support\LatestVersion;
use Illuminate\Console\Command;

final class CheckForUpdates extends Command
{
    protected $signature = 'ojs:updates:check';

    protected $description = 'Ask PKP which version is the newest';

    public function handle(LatestVersion $latest): int
    {
        $latest->refresh();
        $this->components->info($latest->isNewer()
            ? "Version {$latest->get()['version']} is available."
            : 'This is the newest version.');

        return self::SUCCESS;
    }
}
