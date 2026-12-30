<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Console\Command;
use Pkp\Core\Plugins\PluginInstaller;
use Pkp\Core\Plugins\PluginRefused;

final class RemovePlugin extends Command
{
    protected $signature = 'plugin:remove
        {name : As plugin:list shows it}
        {--force : Remove it without asking}';

    protected $description = 'Remove a plugin or a theme. Its settings and tables stay';

    public function handle(PluginInstaller $installer): int
    {
        $name = $this->argument('name');

        try {
            $directory = $installer->find($name);

            if (! $this->option('force') && ! $this->confirm("Delete $directory? The settings and the tables of the plugin stay, for the case that it comes back.")) {
                $this->components->warn('Nothing was removed. Without a terminal, --force says that it is meant.');

                return self::FAILURE;
            }

            $installer->remove($name);
        } catch (PluginRefused $refusal) {
            $this->output->text(explode("\n", $refusal->getMessage()));

            return self::FAILURE;
        }

        $this->components->info("$name is removed. If this server uses php artisan optimize, run it again.");

        return self::SUCCESS;
    }
}
