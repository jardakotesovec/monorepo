<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistics are asked for by period, and counting a log replaces its day.
 * These tables grow by one row for each article and day.
 */
return new class extends Migration
{
    private const array TABLES = [
        'metrics_context',
        'metrics_issue',
        'metrics_submission',
        'metrics_counter_submission_daily',
        'metrics_counter_submission_institution_daily',
        'metrics_submission_geo_daily',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::whenTableDoesntHaveIndex($table, "{$table}_by_date", fn (Blueprint $blueprint) => $blueprint->index(['date', 'context_id'], "{$table}_by_date"));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropIndex("{$table}_by_date"));
        }
    }
};
