<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\Themes;

/**
 * The plugins of version 3 that a context has used and that nothing replaces. What the application itself does today is in
 * its database/data/old_plugins.php.
 */
final readonly class OldPlugins
{
    /** Kinds of plugins that had no switch: installed was on. */
    private const array ALWAYS_ON = ['plugins.gateways', 'plugins.importexport', 'plugins.metadata', 'plugins.oaiMetadataFormats', 'plugins.paymethod', 'plugins.reports'];

    /** The theme that came with every version 3. */
    private const string DEFAULT_THEME = 'default';

    public function __construct(private ApplicationDefinition $application, private PluginManager $plugins, private Themes $themes) {}

    /** @return list<string> a line for each, with the contexts that used it */
    public function withoutSuccessor(): array
    {
        return [...$this->switchedOn(), ...$this->alwaysOn()];
    }

    /**
     * Whoever had a theme that is not there any more gets the default one, which looks most like version 3. New contexts can
     * begin with another one, but that is no reason to change the look of an old one. A theme that was ported is found by
     * its old name, too: "defaultManuscript" is "default-manuscript" now.
     *
     * @return list<string> a line for each theme, with those who had it
     */
    public function replaceThemes(): array
    {
        $installed = array_map(fn (Manifest $theme) => $theme->name, $this->themes->all());
        $ported = fn (string $oldName) => array_find($installed, fn (string $name) => $name === Str::kebab($oldName));

        return collect([Site::current()])->concat(Context::query()->orderBy('path')->get())
            // As it is stored, for the model has an answer in any case.
            ->groupBy(fn (Context|Site $owner) => (string) $owner->settingRows->firstWhere('setting_name', 'themePluginPath')?->setting_value)
            ->forget($installed)
            ->each(fn (Collection $owners, string $theme) => $owners->each(fn (Context|Site $owner) => $owner->update(['theme_plugin_path' => $ported($theme) ?? self::DEFAULT_THEME])))
            ->reject(fn (Collection $owners, string $theme) => $ported($theme) !== null)
            ->forget('')
            ->map(fn (Collection $owners, string $theme) => "$theme: "
                .$owners->map(fn (Context|Site $owner) => $owner instanceof Context ? $owner->path : 'the pages of the site')->implode(', '))
            ->values()->all();
    }

    /** @return list<string> */
    private function switchedOn(): array
    {
        $installed = DB::table('versions')->where('current', 1)->where('product_type', 'like', 'plugins.%')->get()
            ->keyBy(fn (object $plugin) => Str::lower($plugin->product_class_name ?: "{$plugin->product}Plugin"));

        $context = $this->application->context();

        return DB::table('plugin_settings')
            ->leftJoin($context->table, "$context->table.$context->key", 'plugin_settings.context_id')
            ->where('setting_name', 'enabled')->where('setting_value', '1')
            ->orderBy('plugin_name')->orderBy("$context->table.path")
            ->get(['plugin_name', "$context->table.path"])
            ->groupBy(fn (object $row) => Str::lower($row->plugin_name))
            ->diffKeys(array_flip([...DefaultText::data('old_plugins')['replaced'], ...$this->successors(), ...$this->customBlocks()]))
            // Themes have a switch too, but one of them is chosen, see replaceThemes().
            ->reject(fn (Collection $rows, string $name) => ($installed[$name]->product_type ?? '') === 'plugins.themes')
            ->map(fn (Collection $rows, string $name) => ($installed[$name]->product ?? $name).': '
                .$rows->map(fn (object $row) => $row->path ?? 'the whole site')->implode(', '))
            ->values()->all();
    }

    /** @return list<string> */
    private function alwaysOn(): array
    {
        $successors = $this->successors();
        $builtIn = DefaultText::data('old_plugins')['built_in'];

        return DB::table('versions')->where('current', 1)->whereIn('product_type', self::ALWAYS_ON)->orderBy('product')->get()
            ->reject(fn (object $plugin) => in_array($plugin->product, $builtIn[$plugin->product_type] ?? [], true)
                || in_array(Str::lower((string) $plugin->product_class_name), $successors, true))
            ->map(fn (object $plugin) => "$plugin->product: installed for the whole site")
            ->values()->all();
    }

    /** @return list<string> */
    private function successors(): array
    {
        return array_values(array_map(fn (Manifest $plugin) => $plugin->settingsName, $this->plugins->all()));
    }

    /** @return list<string> texts for the sidebar, which were stored like plugins */
    private function customBlocks(): array
    {
        return DB::table('plugin_settings')->where('plugin_name', 'customblockmanagerplugin')->where('setting_name', 'blocks')->pluck('setting_value')
            ->flatMap(fn (?string $blocks) => array_filter((array) json_decode($blocks ?? '', true), is_string(...)))
            ->map(Str::lower(...))->values()->all();
    }
}
