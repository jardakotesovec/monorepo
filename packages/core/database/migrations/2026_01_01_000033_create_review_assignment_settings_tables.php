<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('review_assignment_settings', function (Blueprint $table) {
            $table->bigIncrements('review_assignment_settings_id')->primary()->comment('Primary key.');
            $table->bigInteger('review_id')->comment('Foreign key referencing record in review_assignments table');
            $table->string('locale', 28)->nullable()->comment('Locale key.');
            $table->string('setting_name', 255)->comment('Name of settings record.');
            $table->mediumText('setting_value')->nullable()->comment('Settings value.');

            $table->unique(['review_id', 'locale', 'setting_name'], 'review_assignment_settings_unique');
            $table->foreign('review_id')->references('review_id')->on('review_assignments')->onDelete('cascade')->onUpdate('cascade');
            $table->index(['review_id'], 'review_assignment_settings_review_id');
        });
    }
};
