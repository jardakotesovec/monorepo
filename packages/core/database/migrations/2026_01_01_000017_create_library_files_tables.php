<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

return new class extends Migration
{
    public function up(): void
    {
        // Library files for a context
        Schema::create('library_files', function (Blueprint $table) {
            $table->comment('Library files can be associated with the context (press/server/journal) or with individual submissions, and are typically forms, agreements, and other administrative documents that are not part of the scholarly content.');
            $table->bigInteger('file_id')->autoIncrement();

            $table->bigInteger('context_id');
            $table->foreign('context_id', 'library_files_context_id')->references(ApplicationDefinition::current()->context()->key)->on(ApplicationDefinition::current()->context()->table)->onDelete('cascade');
            $table->index(['context_id'], 'library_files_context_id');

            $table->string('file_name', 255);
            $table->string('original_file_name', 255);
            $table->string('file_type', 255);
            $table->bigInteger('file_size');
            $table->smallInteger('type');
            $table->datetime('date_uploaded');
            $table->datetime('date_modified');

            $table->bigInteger('submission_id')->nullable();
            $table->foreign('submission_id')->references('submission_id')->on('submissions')->onDelete('cascade');
            $table->index(['submission_id'], 'library_files_submission_id');

            $table->smallInteger('public_access')->default(0)->nullable();
        });

        // Library file metadata.
        Schema::create('library_file_settings', function (Blueprint $table) {
            $table->comment('More data about library files, including localized content such as names.');
            $table->bigIncrements('library_file_setting_id');
            $table->bigInteger('file_id');
            $table->foreign('file_id')->references('file_id')->on('library_files')->onDelete('cascade');
            $table->index(['file_id'], 'library_file_settings_file_id');

            $table->string('locale', 28)->default('');
            $table->string('setting_name', 255);
            $table->mediumText('setting_value')->nullable();
            $table->string('setting_type', 6)->comment('(bool|int|float|string|object|date)');

            $table->unique(['file_id', 'locale', 'setting_name'], 'library_file_settings_unique');
        });
    }
};
