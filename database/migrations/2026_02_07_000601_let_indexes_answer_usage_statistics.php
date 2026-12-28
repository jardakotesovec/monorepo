<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Statistics add up many rows. With all their columns in the index the database does not have to look up each row, which
 * is what took MySQL more than ten seconds for two million of them. Both indexes replace one that has the same first columns.
 */
return new class extends Migration
{
    private const string BY_ARTICLE = 'ms_context_id_submission_id_assoc_type_file_type';

    public function up(): void
    {
        foreach ([
            'metrics_submission_of_period' => ['date', 'context_id', 'submission_id', 'assoc_type', 'file_type', 'submission_file_id', 'metric'],
            'metrics_submission_of_article' => ['context_id', 'submission_id', 'assoc_type', 'file_type', 'date', 'submission_file_id', 'metric'],
        ] as $name => $columns) {
            Schema::whenTableDoesntHaveIndex('metrics_submission', $name, fn (Blueprint $table) => $table->index($columns, $name));
        }

        foreach (['metrics_submission_by_date', self::BY_ARTICLE] as $name) {
            Schema::whenTableHasIndex('metrics_submission', $name, fn (Blueprint $table) => $table->dropIndex($name));
        }
    }

    public function down(): void
    {
        Schema::table('metrics_submission', function (Blueprint $table) {
            $table->index(['date', 'context_id'], 'metrics_submission_by_date');
            $table->index(['context_id', 'submission_id', 'assoc_type', 'file_type'], self::BY_ARTICLE);
        });

        Schema::table('metrics_submission', function (Blueprint $table) {
            $table->dropIndex('metrics_submission_of_period');
            $table->dropIndex('metrics_submission_of_article');
        });
    }
};
