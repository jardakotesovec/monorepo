<?php

namespace Pkp\Core\Console\Commands;

use Pkp\Core\Support\LatestVersion;

final class CheckForUpdates extends ApplicationCommand
{
    protected $signature = 'app:updates:check';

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
