<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->down();

        Schema::create('tool_runs', function (Blueprint $table) {
            $table->comment('Imports and exports that wait, run or have run. Kept for some days with their files.');
            $table->bigInteger('tool_run_id')->autoIncrement();
            $table->bigInteger('journal_id');
            $table->bigInteger('user_id')->nullable()->comment('Who started it. Null for a command.');
            $table->string('tool', 64);
            $table->string('operation', 64);
            $table->string('status', 16);
            $table->json('input')->comment('What was chosen: ids, everything, options.');
            $table->string('source_name')->nullable()->comment('Name of the file that is imported.');
            $table->string('result_name')->nullable()->comment('Name of the file that was written.');
            $table->json('report')->nullable()->comment('What came in and what went wrong.');
            $table->smallInteger('starts')->default(0)->comment('More than one if a worker was stopped in the middle.');
            $table->datetime('date_created');
            $table->datetime('date_started')->nullable();
            $table->datetime('date_finished')->nullable();

            $table->index(['journal_id', 'user_id'], 'tool_runs_journal_id_user_id');
            $table->index(['user_id'], 'tool_runs_user_id');

            $table->foreign('journal_id', 'tool_runs_journal_id_foreign')
                ->references('journal_id')->on('journals')
                ->onDelete('cascade');
            $table->foreign('user_id', 'tool_runs_user_id_foreign')
                ->references('user_id')->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_runs');
    }
};
