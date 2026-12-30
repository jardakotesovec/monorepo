<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Upgrade\OldContexts;

/**
 * In version 3 each block of the sidebar was a plugin. One that was chosen while its plugin was off did not show. There
 * is no such switch any more, so it is taken off the list. Managers can choose it again. Names were compared without
 * regard to case, and some plugins had capitals in theirs: all are written small now, as the settings know them.
 */
return new class extends Migration
{
    private const array BLOCKS = [
        'browseblockplugin', 'developedbyblockplugin', 'informationblockplugin', 'languagetoggleblockplugin', 'makesubmissionblockplugin', 'subscriptionblockplugin',
    ];

    /** The switch of all texts that managers wrote for the sidebar. Their keys are in its setting `blocks`. */
    private const string WRITTEN_BLOCKS = 'customblockmanagerplugin';

    public function up(): void
    {
        if (! OldContexts::exist()) {
            return;
        }

        ['table' => $contexts, 'key' => $key] = (array) ApplicationDefinition::current()->context();
        $this->clean(Str::singular($contexts).'_settings', $key);
        $this->clean('site_settings', null);
    }

    /** @param ?string $key the column with the context, null: the settings of the whole site */
    private function clean(string $table, ?string $key): void
    {
        foreach (DB::table($table)->where('setting_name', 'sidebar')->get() as $row) {
            $chosen = array_filter((array) json_decode((string) $row->setting_value, true), is_string(...));
            $hidden = $this->hidden($key === null ? null : (int) $row->$key);
            $shown = array_values(array_diff(array_map(Str::lower(...), $chosen), $hidden));

            if ($shown !== $chosen) {
                DB::table($table)->where(['setting_name' => 'sidebar', ...$key === null ? [] : [$key => $row->$key]])->update(['setting_value' => json_encode($shown)]);
            }
        }
    }

    /** @return list<string> */
    private function hidden(?int $context): array
    {
        $settings = DB::table('plugin_settings')->where('context_id', $context);
        $on = $settings->clone()->where(['setting_name' => 'enabled', 'setting_value' => '1'])->pluck('plugin_name')->map(Str::lower(...))->all();
        $written = in_array(self::WRITTEN_BLOCKS, $on, true) ? null : $settings->clone()->where(['plugin_name' => self::WRITTEN_BLOCKS, 'setting_name' => 'blocks'])->value('setting_value');

        return [...array_diff(self::BLOCKS, $on), ...array_map(Str::lower(...), array_filter((array) json_decode((string) $written, true), is_string(...)))];
    }
};
