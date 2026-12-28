<?php

namespace App\Console\Commands;

use App\Translation\PoLoader;
use Illuminate\Console\Command;

final class ClearMessages extends Command
{
    protected $signature = 'lang:clear';

    protected $description = 'Clear the compiled translations. optimize:clear and ojs:upgrade do so, too';

    public function handle(PoLoader $messages): int
    {
        $messages->clear();
        $this->components->info('Compiled translations cleared successfully.');

        return self::SUCCESS;
    }
}
