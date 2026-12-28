<?php

namespace App\Upgrade;

use App\Models\Journal;
use App\Models\Site;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use App\Website\Themes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The plugins of version 3 that a journal has used and that nothing replaces.
 * Where the others are now is in a table in docs/refactor/plugins.md.
 */
final readonly class OldPlugins
{
    /** Names in plugin_settings of those that the application itself replaces. */
    private const array IN_CORE = [
        'browseblockplugin', 'developedbyblockplugin', 'informationblockplugin', 'languagetoggleblockplugin', 'makesubmissionblockplugin', 'subscriptionblockplugin',
        'creditplugin', 'customblockmanagerplugin', 'driverplugin', 'dublincoremetaplugin', 'fundingplugin', 'googlescholarplugin', 'htmlarticlegalleyplugin',
        'jatstemplateplugin', 'orcidprofileplugin', 'staticpagesplugin', 'tinymceplugin', 'usageeventplugin', 'manualpayment',
        // Each came with a plugin of its agency.
        'crossrefexportplugin', 'dataciteexportplugin', 'doajexportplugin',
    ];

    /** Kinds of plugins that had no switch: installed was on. */
    private const array ALWAYS_ON = ['plugins.gateways', 'plugins.importexport', 'plugins.metadata', 'plugins.oaiMetadataFormats', 'plugins.paymethod', 'plugins.reports'];

    /** Those of version 3 itself. All of them are there in some way. */
    private const array BUNDLED = [
        'plugins.importexport' => ['native', 'pubmed', 'users'],
        'plugins.metadata' => ['dc11'],
        'plugins.oaiMetadataFormats' => ['dc', 'marc', 'marcxml', 'oaiJats'],
        'plugins.paymethod' => ['manual', 'paypal'],
        'plugins.reports' => ['articles', 'counter', 'reviewReport', 'subscriptions'],
    ];

    public function __construct(private PluginManager $plugins, private Themes $themes) {}

    /** @return list<string> a line for each, with the journals that used it */
    public function withoutSuccessor(): array
    {
        return [...$this->switchedOn(), ...$this->alwaysOn(), ...$this->themesInUse()];
    }

    /** @return list<string> */
    private function switchedOn(): array
    {
        $installed = DB::table('versions')->where('current', 1)->where('product_type', 'like', 'plugins.%')->get()
            ->keyBy(fn (object $plugin) => Str::lower($plugin->product_class_name ?: "{$plugin->product}Plugin"));

        return DB::table('plugin_settings')
            ->leftJoin('journals', 'journals.journal_id', 'plugin_settings.context_id')
            ->where('setting_name', 'enabled')->where('setting_value', '1')
            ->orderBy('plugin_name')->orderBy('journals.path')
            ->get(['plugin_name', 'journals.path'])
            ->groupBy(fn (object $row) => Str::lower($row->plugin_name))
            ->diffKeys(array_flip([...self::IN_CORE, ...$this->successors(), ...$this->customBlocks()]))
            // Themes have a switch too, but one of them is chosen, see below.
            ->reject(fn (Collection $rows, string $name) => ($installed[$name]->product_type ?? '') === 'plugins.themes')
            ->map(fn (Collection $rows, string $name) => ($installed[$name]->product ?? $name).': '
                .$rows->map(fn (object $row) => $row->path ?? 'the whole site')->implode(', '))
            ->values()->all();
    }

    /** @return list<string> */
    private function alwaysOn(): array
    {
        $successors = $this->successors();

        return DB::table('versions')->where('current', 1)->whereIn('product_type', self::ALWAYS_ON)->orderBy('product')->get()
            ->reject(fn (object $plugin) => in_array($plugin->product, self::BUNDLED[$plugin->product_type] ?? [], true)
                || in_array(Str::lower((string) $plugin->product_class_name), $successors, true))
            ->map(fn (object $plugin) => "$plugin->product: installed for all journals")
            ->values()->all();
    }

    /** @return list<string> */
    private function themesInUse(): array
    {
        $names = array_map(fn (Manifest $theme) => $theme->name, $this->themes->all());

        return collect([Site::current()])->concat(Journal::query()->orderBy('path')->get())
            ->reject(fn (Journal|Site $owner) => blank($owner->theme_plugin_path) || in_array($owner->theme_plugin_path, $names, true))
            ->groupBy(fn (Journal|Site $owner) => $owner->theme_plugin_path)
            ->map(fn (Collection $owners, string $theme) => "the theme $theme, readers see Eidos now: "
                .$owners->map(fn (Journal|Site $owner) => $owner instanceof Journal ? $owner->path : 'the pages of the site')->implode(', '))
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
