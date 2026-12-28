<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A journal that sends no acknowledgement had no setting at all, which now means
 * the default. Say "off" where it is meant.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('journal_settings')->where('setting_name', 'submissionAcknowledgement')->where('setting_value', '')->delete();

        $rows = DB::table('journals')
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('journal_settings')
                ->whereColumn('journal_settings.journal_id', 'journals.journal_id')
                ->where('setting_name', 'submissionAcknowledgement')
                ->whereNotNull('setting_value'))
            ->pluck('journal_id')
            ->map(fn (int $id) => ['journal_id' => $id, 'locale' => '', 'setting_name' => 'submissionAcknowledgement', 'setting_value' => 'off']);

        DB::table('journal_settings')->upsert($rows->all(), ['journal_id', 'locale', 'setting_name'], ['setting_value']);
    }
};
