<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Upgrade\OldContexts;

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
        if (! OldContexts::exist()) {
            return;
        }

        foreach (DB::table('journals')->pluck('journal_id') as $journal) {
            foreach (self::ONCE_FOR_THE_SITE as $plugin) {
                $isOn = DB::table('plugin_settings')->where(['plugin_name' => $plugin, 'setting_name' => 'enabled', 'setting_value' => '1'])->whereNull('context_id')->exists();
                DB::table('plugin_settings')->updateOrInsert(
                    ['plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => 'enabled'],
                    ['setting_value' => $isOn ? '1' : '0'],
                );
            }
        }

        OldContexts::keepPluginsOff(self::NOW_ON_BY_DEFAULT);
    }
};
