<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Pkp\Core\Plugins\PluginManager;
use Symfony\Component\Console\Formatter\OutputFormatter;

/** The plugins of this installation, with what is wrong with them. */
final class ListPlugins extends Command
{
    protected $signature = 'plugin:list
        {name? : Only this one. The command fails if it does not work}';

    protected $description = 'Show the plugins and themes, and why some do not work';

    public function handle(PluginManager $plugins): int
    {
        $rows = [];

        foreach ($plugins->all() as $name => $plugin) {
            // To see whether it can say what can be set. The options of a theme depend on the context.
            $plugin->isTheme() || $plugins->fieldsOf($plugin);
            $rows[$name] = [$name, $plugin->version, Str::after($plugin->directory, base_path().'/'), match (true) {
                ! $plugins->works($name) => $this->reason($plugins, $name),
                ! $plugin->isTriedWith(config('pkp.version')) => 'Made for '.implode(', ', $plugin->compatible),
                default => '',
            }];
        }

        foreach ($plugins->unreadable() as $directory) {
            $rows[$directory] = [$directory, '', '', $this->reason($plugins, $directory)];
        }

        ksort($rows);
        $name = $this->argument('name');

        if ($name !== null) {
            $rows = array_intersect_key($rows, [$name => true]);
        }

        if ($rows === []) {
            $this->components->error($name === null ? 'There are no plugins.' : "There is no plugin [$name].");
        } else {
            $this->table(['Name', 'Version', 'Directory', 'Problem'], array_map(fn (array $row) => array_map(OutputFormatter::escape(...), $row), $rows));
        }

        return $name === null || $plugins->works($name) ? self::SUCCESS : self::FAILURE;
    }

    private function reason(PluginManager $plugins, string $name): string
    {
        return str_replace(base_path().'/', '', $plugins->failures()[$name]);
    }
}
