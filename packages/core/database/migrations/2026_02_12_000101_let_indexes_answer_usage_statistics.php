<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistics are asked for by period, and counting a log replaces its day. These tables grow by one row for each work and
 * day, so the largest one has all columns that are added up in its indexes. Some applications have done this before.
 */
return new class extends Migration
{
    private const array BY_DATE = [
        'metrics_context',
        'metrics_counter_submission_daily',
        'metrics_counter_submission_institution_daily',
        'metrics_submission_geo_daily',
    ];

    private const array OF_SUBMISSIONS = [
        'metrics_submission_of_period' => ['date', 'context_id', 'submission_id', 'assoc_type', 'file_type', 'submission_file_id', 'metric'],
        'metrics_submission_of_article' => ['context_id', 'submission_id', 'assoc_type', 'file_type', 'date', 'submission_file_id', 'metric'],
    ];

    /** Has the first columns of one of these. */
    private const string REPLACED = 'ms_context_id_submission_id_assoc_type_file_type';

    public function up(): void
    {
        foreach (self::BY_DATE as $table) {
            Schema::whenTableDoesntHaveIndex($table, "{$table}_by_date", fn (Blueprint $blueprint) => $blueprint->index(['date', 'context_id'], "{$table}_by_date"));
        }

        foreach (self::OF_SUBMISSIONS as $name => $columns) {
            Schema::whenTableDoesntHaveIndex('metrics_submission', $name, fn (Blueprint $table) => $table->index($columns, $name));
        }

        Schema::whenTableHasIndex('metrics_submission', self::REPLACED, fn (Blueprint $table) => $table->dropIndex(self::REPLACED));
    }
};
