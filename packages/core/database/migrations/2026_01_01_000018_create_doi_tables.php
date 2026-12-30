<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

return new class extends Migration
{
    public function up(): void
    {
        // NB: A foreign key constraint is placed on context_id, but this is application dependent and
        // needs to be added once the context has been created.
        // It will reference the app specific column (e.g. journal_id, press_id, etc.).
        Schema::create('dois', function (Blueprint $table) {
            $table->comment('Stores all DOIs used in the system.');
            $table->bigInteger('doi_id')->autoIncrement();

            $table->bigInteger('context_id');
            $table->foreign('context_id')->references(ApplicationDefinition::current()->context()->key)->on(ApplicationDefinition::current()->context()->table)->onDelete('cascade');
            $table->index(['context_id'], 'dois_context_id');

            $table->string('doi');
            $table->smallInteger('status')->default(1);
        });

        // Settings
        Schema::create('doi_settings', function (Blueprint $table) {
            $table->comment('More data about DOIs, including the registration agency.');
            $table->bigIncrements('doi_setting_id');
            $table->bigInteger('doi_id');
            $table->string('locale', 28)->default('');
            $table->string('setting_name', 255);
            $table->mediumText('setting_value')->nullable();

            $table->unique(['doi_id', 'locale', 'setting_name'], 'doi_settings_unique');
            $table->index(['doi_id'], 'doi_settings_doi_id');
            $table->foreign('doi_id')->references('doi_id')->on('dois')->cascadeOnDelete();
        });
    }
};
