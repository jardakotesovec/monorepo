<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funding_grants', function (Blueprint $table) {
            $table->comment('Grants behind a submission, with the reports that funders want.');
            $table->bigInteger('grant_id')->autoIncrement();
            $table->bigInteger('submission_id');
            $table->string('funder');
            $table->string('number')->nullable();
            $table->date('report_due_date')->nullable();
            $table->date('report_date')->nullable();
            $table->datetime('reminded_at')->nullable();
            $table->datetime('confirmed_at')->nullable();

            $table->index(['submission_id'], 'funding_grants_submission_id');
            $table->foreign('submission_id', 'funding_grants_submission_id_foreign')
                ->references('submission_id')->on('submissions')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('funding_grants');
    }
};
