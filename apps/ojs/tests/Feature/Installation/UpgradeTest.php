<?php

namespace Tests\Feature\Installation;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\BeginsWithVersion3;
use Pkp\Core\Website\Themes;
use Tests\TestCase;

/** The plugins of OJS 3.6. What every application does in an upgrade is in UpgradeCommandTest of the core. */
final class UpgradeTest extends TestCase
{
    use BeginsWithVersion3;

    public function test_plugins_are_on_and_off_as_before(): void
    {
        [$physics, $chemistry] = [$this->idOfOld('physics'), $this->idOfOld('chemistry')];
        $store = fn (string $plugin, ?int $journal, array $settings) => array_map(fn (string $name, string $value) => DB::table('plugin_settings')->insert([
            'plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string',
        ]), array_keys($settings), $settings);
        $install = fn (string $type, string $product, string $class) => DB::table('versions')->insert([
            'major' => 1, 'date_installed' => '2026-01-05', 'current' => 1, 'product_type' => "plugins.$type", 'product' => $product, 'product_class_name' => $class,
        ]);

        $store('googleanalyticsplugin', $physics, ['enabled' => '1', 'googleAnalyticsSiteId' => 'G-1']);
        $store('pflplugin', $physics, ['enabled' => '1', 'includeDoaj' => '1', 'dateStart' => '2024-01-01']);
        $store('pflplugin', $chemistry, ['enabled' => '0']);
        $store('webfeedplugin', $physics, ['enabled' => '1']);
        $store('webfeedplugin', $chemistry, ['enabled' => '0']);
        $store('recommendbyauthorplugin', null, ['enabled' => '1']);
        $store('tinymceplugin', $physics, ['enabled' => '1']);
        $store('customblockmanagerplugin', $physics, ['enabled' => '1', 'blocks' => '["Sponsors"]']);
        $store('sponsors', $physics, ['enabled' => '1']);
        $store('lensgalleyplugin', $physics, ['enabled' => '1']);
        $store('lensgalleyplugin', $chemistry, ['enabled' => '1']);
        $store('defaultthemeplugin', $physics, ['enabled' => '1']);
        $store('acronplugin', null, ['enabled' => '1']);
        $store('unusedplugin', $physics, ['enabled' => '0']);
        $install('generic', 'lensGalley', 'LensGalleyPlugin');
        $install('themes', 'default', 'DefaultThemePlugin');
        $install('reports', 'counter', '');
        $install('reports', 'ownReport', 'OwnReportPlugin');

        $this->artisan('ojs:upgrade --force')->assertSuccessful()
            ->expectsOutputToContain('lensGalley: chemistry, physics')
            ->expectsOutputToContain('ownReport: installed for the whole site')
            ->doesntExpectOutputToContain('sponsors')->doesntExpectOutputToContain('tinymce')->doesntExpectOutputToContain('unused')->doesntExpectOutputToContain('acron')
            ->doesntExpectOutputToContain('counter')->doesntExpectOutputToContain('google')->doesntExpectOutputToContain('DefaultTheme');

        $plugins = app(PluginManager::class);
        $isOn = fn (string $plugin) => array_map(fn (int $journal) => $plugins->isActive($plugin, Journal::findOrFail($journal)), [$physics, $chemistry]);
        $this->assertSame([[true, false], [true, false], [true, false]], array_map($isOn, ['google-analytics', 'publication-facts-label', 'web-feed']));
        $this->assertSame([[true, true], [false, false]], array_map($isOn, ['recommend-by-author', 'recommend-by-similarity']));
        // Nobody had switched it on. The reports had no switch.
        $this->assertSame([[false, false], [true, true]], array_map($isOn, ['citation-styles', 'articles-report']));
        $this->assertSame('G-1', $plugins->settings('google-analytics', $physics)->get('google_analytics_site_id'));
        $this->assertSame([true, '2024-01-01'], [
            $plugins->settings('publication-facts-label', $physics)->get('include_doaj'), $plugins->settings('publication-facts-label', $physics)->get('start_date')->toDateString(),
        ]);

        // What a manager changes afterwards stays.
        $plugins->settings('recommend-by-author', $physics)->setEnabled(false);
        $this->artisan('ojs:upgrade --force')->assertSuccessful();
        $this->assertSame('0', DB::table('plugin_settings')->where(['plugin_name' => 'recommendbyauthorplugin', 'context_id' => $physics, 'setting_name' => 'enabled'])->value('setting_value'));
    }

    /** As the form of 3.6 has written them: words for switches, and a list that is encoded twice. */
    public function test_the_options_of_the_default_theme_stay(): void
    {
        $this->storeOldSetting('physics', 'themePluginPath', 'default');
        $options = [
            'typography' => 'lora', 'baseColour' => '#8C1D40', 'showDescriptionInJournalIndex' => 'true', 'useHomepageImageAsHeader' => 'false',
            'displayStats' => 'bar', 'journalContentOrganization' => '"[\\"3\\",\\"2\\"]"',
        ];

        foreach ($options as $name => $value) {
            DB::table('plugin_settings')->insert([
                'plugin_name' => 'defaultthemeplugin', 'context_id' => $this->idOfOld('physics'), 'setting_name' => $name, 'setting_value' => $value,
                'setting_type' => $name === 'journalContentOrganization' ? 'object' : 'string',
            ]);
        }

        $this->artisan('ojs:upgrade --force')->assertSuccessful();

        $theme = app(Themes::class)->of(Journal::findOrFail($this->idOfOld('physics')));
        $this->assertSame([
            'typography' => 'lora', 'base_colour' => '#8C1D40', 'show_description_in_journal_index' => true, 'journal_content_organization' => ['3', '2'],
            'use_homepage_image_as_header' => false, 'display_stats' => 'bar',
        ], $theme->options());
    }
}
