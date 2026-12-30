<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The column was called journal_id before other applications had this table. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tool_runs', 'journal_id')) {
            return;
        }

        Schema::table('tool_runs', fn (Blueprint $table) => $table->dropForeign('tool_runs_journal_id_foreign'));

        Schema::table('tool_runs', function (Blueprint $table) {
            $table->renameColumn('journal_id', 'context_id');
            $table->renameIndex('tool_runs_journal_id_user_id', 'tool_runs_context_id_user_id');
        });

        Schema::table('tool_runs', fn (Blueprint $table) => $table->foreign('context_id', 'tool_runs_context_id_foreign')
            ->references('journal_id')->on('journals')
            ->onDelete('cascade'));
    }
};
