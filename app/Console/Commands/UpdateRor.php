<?php

namespace App\Console\Commands;

use App\Jobs\UpdateRorOrganizations;
use App\Publications\RorRegistry;
use Illuminate\Console\Command;

final class UpdateRor extends Command
{
    protected $signature = 'ojs:ror:update {file? : A dump of ROR (zip) on this server. Without it the newest one is downloaded in the queue}';

    protected $description = 'Bring the organisations for affiliations and funders up to date';

    public function handle(RorRegistry $registry): int
    {
        $file = $this->argument('file');

        if ($file === null) {
            UpdateRorOrganizations::dispatch();
            $this->components->info('The queue does it. What goes wrong is among the failed jobs.');

            return self::SUCCESS;
        }

        if (! is_file($file)) {
            $this->components->error("There is no file $file.");

            return self::FAILURE;
        }

        $this->components->info(UpdateRorOrganizations::import($registry, $file).' organisations are up to date.');

        return self::SUCCESS;
    }
}
