<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Console\Command;
use Pkp\Core\Translation\PoLoader;

final class ClearMessages extends Command
{
    protected $signature = 'lang:clear';

    protected $description = 'Clear the compiled translations. optimize:clear and an upgrade do so, too';

    public function handle(PoLoader $messages): int
    {
        $messages->clear();
        $this->components->info('Compiled translations cleared successfully.');

        return self::SUCCESS;
    }
}
