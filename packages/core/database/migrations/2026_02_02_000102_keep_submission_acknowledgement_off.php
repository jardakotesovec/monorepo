<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;

/**
 * A journal that sends no acknowledgement had no setting at all, which now means
 * the default. Say "off" where it is meant.
 */
return new class extends Migration
{
    public function up(): void
    {
        ['table' => $contexts, 'key' => $key] = (array) ApplicationDefinition::current()->context();
        $settings = Str::singular($contexts).'_settings';

        DB::table($settings)->where('setting_name', 'submissionAcknowledgement')->where('setting_value', '')->delete();

        $rows = DB::table($contexts)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from($settings)
                ->whereColumn("$settings.$key", "$contexts.$key")
                ->where('setting_name', 'submissionAcknowledgement')
                ->whereNotNull('setting_value'))
            ->pluck($key)
            ->map(fn (int $id) => [$key => $id, 'locale' => '', 'setting_name' => 'submissionAcknowledgement', 'setting_value' => 'off']);

        DB::table($settings)->upsert($rows->all(), [$key, 'locale', 'setting_name'], ['setting_value']);
    }
};
