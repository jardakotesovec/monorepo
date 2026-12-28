<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The key and the choice to register automatically were kept under the name of a second plugin. */
return new class extends Migration
{
    public function up(): void
    {
        $this->move(from: 'doajexportplugin', to: 'doajplugin');
    }

    public function down(): void
    {
        $this->move(from: 'doajplugin', to: 'doajexportplugin');
    }

    private function move(string $from, string $to): void
    {
        $rows = DB::table('plugin_settings')
            ->whereRaw('lower(plugin_name) = ?', [$from])
            ->whereIn('setting_name', ['apiKey', 'automaticRegistration'])
            ->get(['plugin_setting_id', 'context_id', 'setting_name']);

        foreach ($rows as $row) {
            $exists = DB::table('plugin_settings')->where('plugin_name', $to)->where('context_id', $row->context_id)->where('setting_name', $row->setting_name)->exists();

            if (! $exists) {
                DB::table('plugin_settings')->where('plugin_setting_id', $row->plugin_setting_id)->update(['plugin_name' => $to]);
            }
        }
    }
};
