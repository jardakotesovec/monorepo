<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** What the feeds have was a yes or no at first. Journals that never changed it got their latest articles. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('plugin_settings')
            ->whereRaw('lower(plugin_name) = ?', ['webfeedplugin'])
            ->where('setting_name', 'displayItems')
            ->whereNotIn('setting_value', ['recent', 'issue'])
            ->update(['setting_value' => 'recent', 'setting_type' => 'string']);
    }
};
