<?php

namespace Pkp\Core\Plugins;

use Pkp\Core\Website\ActiveTheme;

/** Addresses of the scripts and styles that plugins and themes bring. Those for the editorial interface are in EditorialPlugins. */
final readonly class PluginFiles
{
    public function __construct(private PluginManager $plugins) {}

    /** @return list<string> those of plugins first, so that the theme can overrule them */
    public function siteStyles(ActiveTheme $theme): array
    {
        return $this->addresses($theme, fn (Manifest $plugin) => $plugin->siteStyles);
    }

    /** @return list<string> */
    public function siteScripts(ActiveTheme $theme): array
    {
        return $this->addresses($theme, fn (Manifest $plugin) => $plugin->siteScripts);
    }

    /**
     * @param  callable(Manifest): list<string>  $files
     * @return list<string>
     */
    private function addresses(ActiveTheme $theme, callable $files): array
    {
        return collect($this->plugins->all())
            ->filter(fn (Manifest $plugin) => $files($plugin) !== [] && ! $plugin->isTheme() && $this->plugins->isActive($plugin->name))
            ->concat(array_reverse($theme->chain))
            ->flatMap(fn (Manifest $plugin) => $this->urls($plugin, $files($plugin)))
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $files  relative to the plugin, in its directory dist
     * @return list<string>
     */
    public function urls(Manifest $plugin, array $files): array
    {
        return array_map(fn (string $file) => route('pluginFile', [
            'name' => $plugin->name,
            'path' => preg_replace('~^dist/~', '', $file),
            'v' => $plugin->version,
        ]), $files);
    }
}
