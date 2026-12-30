<?php

namespace Pkp\Core\Plugins;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use RuntimeException;
use Throwable;

/**
 * Puts plugins into the directory for those of others, and takes them away. Their settings and tables stay in either case.
 *
 * What is done with a new plugin is done by a new process: this one knows only the plugins that were there when it began.
 */
final readonly class PluginInstaller
{
    /** A larger one is a mistake, and could need more memory than there is. */
    private const int LARGEST_PLUGIN_JSON = 1_000_000;

    public function __construct(private Filesystem $files, private PluginManager $plugins, private ApplicationDefinition $application) {}

    /**
     * Unpack a plugin, in place of the one of this name if there is one. If it does not start or its migrations fail,
     * everything is as it was before, apart from what the migrations have done.
     *
     * @param  string  $archive  a .tar.gz
     *
     * @throws PluginRefused
     */
    public function install(string $archive): Manifest
    {
        if (! $this->files->isWritable($this->directory())) {
            throw new PluginRefused("This user cannot write into {$this->directory()}.");
        }

        // The plugin manager does not look into directories that begin with a dot.
        $unpacked = $this->directory('.new-'.Str::random(10));
        $this->files->makeDirectory($unpacked);

        try {
            new PluginArchive($archive)->unpackTo($unpacked);
            $plugin = $this->manifest($this->pluginJsonIn($unpacked), $unpacked);
            $this->putInPlace($plugin);
        } finally {
            $this->delete($unpacked);
        }

        return $plugin;
    }

    /**
     * @param  string  $name  of the plugin, or of its directory if the plugin.json cannot be read
     *
     * @throws PluginRefused if it is not in the directory for those of others
     */
    public function remove(string $name): void
    {
        $this->delete($this->find($name));
        $this->artisan('optimize:clear', '--except=compiled');
        $this->artisan('queue:restart');
    }

    /**
     * @return string its directory
     *
     * @throws PluginRefused
     */
    public function find(string $name): string
    {
        $directories = array_map(dirname(...), $this->files->glob("{$this->directory()}/*/plugin.json"));

        return array_find($directories, fn (string $directory) => $directory === $this->plugins->find($name)?->directory || basename($directory) === $name)
            ?? throw new PluginRefused("There is no plugin [$name] in {$this->directory()}. One that comes with the application is switched off in the settings instead.");
    }

    /** @throws PluginRefused if there is not exactly one */
    private function pluginJsonIn(string $directory): string
    {
        $files = fn (string $name) => [...$this->files->glob("$directory/$name"), ...$this->files->glob("$directory/*/$name")];
        $found = array_values(array_filter($files('plugin.json'), fn (string $file) => is_file($file) && filesize($file) < self::LARGEST_PLUGIN_JSON));

        if ($found === [] && $old = $files('version.xml')) {
            [$section, $guide] = str_contains($this->files->get($old[0]), 'plugins.themes')
                ? ['Porting a theme of version 3', 'docs/refactor/themes.md']
                : ['Moving an old plugin', 'docs/refactor/plugins.md'];

            throw new PluginRefused("This was made for version 3 and does not work here. How to change it is in the guide, under \"$section\": $guide, which comes with the source code.");
        }

        return count($found) === 1 ? $found[0] : throw new PluginRefused(
            ($found === [] ? 'There is no plugin.json' : 'There is more than one plugin.json').' in the archive. It has to have one directory, that of the plugin.',
        );
    }

    /** @throws PluginRefused if it cannot work here */
    private function manifest(string $file, string $unpacked): Manifest
    {
        try {
            $plugin = $this->plugins->read($file);
        } catch (RuntimeException $exception) {
            throw new PluginRefused(str_replace("$unpacked/", '', $exception->getMessage()), previous: $exception);
        }

        if ($plugin === null) {
            throw new PluginRefused("This plugin is not for {$this->application->name()}. Its plugin.json says in \"apps\" for which applications it is.");
        }

        if (! $plugin->isTriedWith(config('pkp.version'))) {
            throw new PluginRefused("$plugin->name $plugin->version is for {$this->application->name()} ".implode(', ', $plugin->compatible).', and this is '.config('pkp.version').'.');
        }

        return $plugin;
    }

    private function putInPlace(Manifest $plugin): void
    {
        $directory = $this->directory($plugin->name);
        $present = $this->plugins->find($plugin->name)?->directory;

        // Of two in the same place the one with the later name would be taken.
        if ($present !== null && dirname($present) === $this->directory() && $present !== $directory) {
            throw new PluginRefused("The plugin $plugin->name is in $present already. Remove it first.");
        }

        // Also a link that somebody has made to a plugin elsewhere.
        $isThere = file_exists($directory) || is_link($directory);

        if ($isThere && $present !== $directory && ! isset($this->plugins->failures()[$plugin->name])) {
            throw new PluginRefused("There is something else in $directory, which would be lost. Move it away first.");
        }

        $before = $this->directory(".$plugin->name-before-".Str::random(10));
        $isThere && rename($directory, $before);

        try {
            rename($plugin->directory, $directory);
            $this->start($plugin->name, "$directory/database/migrations");
        } catch (Throwable $exception) {
            $this->delete($directory);
            $isThere && rename($before, $directory);
            // Texts of the new one may be in it by now.
            $this->artisan('optimize:clear', '--except=compiled');

            throw $exception;
        }

        $this->delete($before);
    }

    /** @throws PluginRefused with what went wrong */
    private function start(string $name, string $migrations): void
    {
        $this->artisan('optimize:clear', '--except=compiled');

        // A plugin that ends PHP, for example with die(), would end every page as well.
        if (! str_contains($this->artisan('plugin:list', $name), $name)) {
            throw new PluginRefused('PHP ends without an error as soon as the plugin is there.');
        }

        is_dir($migrations) && $this->artisan('migrate', '--force', '--realpath', "--path=$migrations");
        // Workers go on with the old code until somebody tells them.
        $this->artisan('queue:restart');
    }

    /** @return string what it printed */
    private function artisan(string ...$command): string
    {
        $process = Process::path(base_path())->forever()->run([PHP_BINARY, 'artisan', ...$command, '--no-interaction', '--no-ansi']);

        if ($process->failed()) {
            throw new PluginRefused("php artisan $command[0] says:\n".trim($process->output()."\n".$process->errorOutput()));
        }

        return $process->output();
    }

    private function directory(string $name = ''): string
    {
        return rtrim(array_last(config('pkp.plugins'))."/$name", '/');
    }

    /** What a link leads to belongs to somebody else. */
    private function delete(string $directory): void
    {
        is_link($directory) ? unlink($directory) : $this->files->deleteDirectory($directory);
    }
}
