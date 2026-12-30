<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** What the block "Browse" shows was a setting of its plugin. Now the press has it. */
return new class extends Migration
{
    private const array LISTS = ['browseNewReleases' => 'newReleases', 'browseCategories' => 'categories', 'browseSeries' => 'series'];

    public function up(): void
    {
        DB::table('plugin_settings')
            ->whereRaw('lower(plugin_name) = ?', ['browseblockplugin'])
            ->whereIn('setting_name', array_keys(self::LISTS))
            ->whereIn('context_id', DB::table('presses')->select('press_id'))
            ->get(['context_id', 'setting_name', 'setting_value'])
            ->groupBy('context_id')
            ->each(function ($rows, int $press) {
                $chosen = $rows->filter(fn (object $row) => (bool) $row->setting_value)->map(fn (object $row) => self::LISTS[$row->setting_name]);

                // In the order of the block. It can also be none of them.
                DB::table('press_settings')->insertOrIgnore([
                    'press_id' => $press, 'locale' => '', 'setting_name' => 'browseLists',
                    'setting_value' => json_encode(array_values(array_intersect(self::LISTS, $chosen->all())), JSON_THROW_ON_ERROR),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('press_settings')->where('setting_name', 'browseLists')->delete();
    }
};
