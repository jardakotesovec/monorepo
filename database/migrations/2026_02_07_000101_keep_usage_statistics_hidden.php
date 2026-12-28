<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The default theme of version 3 showed the downloads of an article only where
 * a manager had chosen a chart. Its journals have Eidos now, which shows them
 * unless told otherwise.
 */
return new class extends Migration
{
    public function up(): void
    {
        $setting = fn (string $theme, string $name, int $journal) => DB::table('plugin_settings')
            ->where(['plugin_name' => $theme, 'setting_name' => $name, 'context_id' => $journal]);

        foreach (DB::table('journals')->join('journal_settings', 'journal_settings.journal_id', 'journals.journal_id')
            ->where(['setting_name' => 'themePluginPath', 'setting_value' => 'default'])->distinct()->pluck('journals.journal_id') as $journal) {
            $hasChart = $setting('defaultthemeplugin', 'displayStats', $journal)->whereIn('setting_value', ['bar', 'line'])->exists();

            if (! $hasChart && ! $setting('eidostheme', 'usageStatistics', $journal)->exists()) {
                DB::table('plugin_settings')->insert([
                    'plugin_name' => 'eidostheme', 'context_id' => $journal, 'setting_name' => 'usageStatistics', 'setting_value' => 'none',
                ]);
            }
        }
    }
};
