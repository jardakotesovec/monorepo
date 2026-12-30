<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** For the lists of submissions, which every editor opens many times a day. */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            // One list is a state and a stage of a journal, and begins with the newest.
            'submissions_editorial_lists' => ['context_id', 'status', 'stage_id', 'submission_id'],
            'submissions_by_stage' => ['context_id', 'stage_id', 'submission_id'],
            'submissions_by_activity' => ['context_id', 'date_last_activity', 'submission_id'],
        ] as $name => $columns) {
            Schema::whenTableDoesntHaveIndex('submissions', $name, fn (Blueprint $table) => $table->index($columns, $name));
        }
    }

    public function down(): void
    {
        Schema::table('submissions', function (Blueprint $table) {
            $table->dropIndex('submissions_by_activity');
            $table->dropIndex('submissions_by_stage');
            $table->dropIndex('submissions_editorial_lists');
        });
    }
};
