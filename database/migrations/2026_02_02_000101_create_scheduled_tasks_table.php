<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->down();

        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->comment('When each recurring task ran last. Lets a site without cron catch up.');
            $table->string('name')->primary();
            $table->dateTime('last_started_at');
            $table->dateTime('last_finished_at')->nullable();
            $table->text('last_error')->nullable()->comment('Null if the last run went well.');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_tasks');
    }
};
