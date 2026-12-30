<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Upgrade\TableRepair;

/** What differs in the tables that only presses have, see 2026_02_10_000001 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        // In MySQL the old ones take 16 MB, the new ones took 64 KB.
        foreach (['press_settings', 'publication_format_settings', 'series_settings', 'submission_chapter_settings'] as $settings) {
            Schema::table($settings, fn (Blueprint $table) => $table->mediumText('setting_value')->nullable()->change());
        }

        Schema::table('completed_payments', fn (Blueprint $table) => $table->decimal('amount', 8, 2)->change());

        new TableRepair('submission_chapters')->index(['doi_id']);

        $visit = ['load_id', 'context_id', 'ip'];
        new TableRepair('usage_stats_unique_title_investigations_temporary_records')->index([...$visit, 'user_agent'], 'usti_load_id_context_id_ip_ua')->dropIndex($visit);
        new TableRepair('usage_stats_unique_title_requests_temporary_records')->index([...$visit, 'user_agent'], 'ustr_load_id_context_id_ip_ua')->dropIndex($visit);
    }
};
