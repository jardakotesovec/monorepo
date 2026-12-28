<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Plugins that keep their name in plugin_settings are on or off as before. Two
 * things would change with version 4 without a word: what was switched on for
 * the whole site is now chosen by each journal, and some plugins are on where
 * nobody has decided, which meant off.
 */
return new class extends Migration
{
    private const array ONCE_FOR_THE_SITE = ['recommendbyauthorplugin', 'recommendbysimilarityplugin'];

    private const array NOW_ON_BY_DEFAULT = ['announcementfeedplugin', 'citationstylelanguageplugin', 'doajplugin', 'pdfjsviewerplugin', 'webfeedplugin'];

    public function up(): void
    {
        // In an installation that began with version 4 the defaults are what the journals had all the time.
        if (! DB::table('versions')->where('product_type', 'core')->where('major', '<', 4)->exists()) {
            return;
        }

        $enabled = fn (string $plugin) => DB::table('plugin_settings')->where('plugin_name', $plugin)->where('setting_name', 'enabled');

        foreach (DB::table('journals')->pluck('journal_id') as $journal) {
            foreach (self::ONCE_FOR_THE_SITE as $plugin) {
                $isOn = $enabled($plugin)->whereNull('context_id')->where('setting_value', '1')->exists();
                DB::table('plugin_settings')->updateOrInsert(
                    ['plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => 'enabled'],
                    ['setting_value' => $isOn ? '1' : '0'],
                );
            }

            foreach (self::NOW_ON_BY_DEFAULT as $plugin) {
                if (! $enabled($plugin)->where('context_id', $journal)->exists()) {
                    DB::table('plugin_settings')->insert(['plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => 'enabled', 'setting_value' => '0']);
                }
            }
        }
    }
};
