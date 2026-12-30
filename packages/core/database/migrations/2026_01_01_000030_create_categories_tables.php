<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->comment('Categories permit the organization of submissions into a heirarchical structure.');
            $table->bigInteger('category_id')->autoIncrement();

            $table->bigInteger('context_id');
            $table->foreign('context_id')->references(ApplicationDefinition::current()->context()->key)->on(ApplicationDefinition::current()->context()->table)->onDelete('cascade');
            $table->index(['context_id'], 'category_context_id');

            $table->bigInteger('parent_id')->nullable(); // Self-referential foreign key set below

            $table->string('path', 255);
            $table->text('image')->nullable();

            $table->index(['context_id', 'parent_id'], 'category_context_parent_id');
            $table->unique(['context_id', 'path'], 'category_path');
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->foreign('parent_id')->references('category_id')->on('categories')->onDelete('set null');
            $table->index(['parent_id'], 'category_parent_id');
        });

        // Category-specific settings
        Schema::create('category_settings', function (Blueprint $table) {
            $table->comment('More data about categories, including localized properties such as names.');
            $table->bigIncrements('category_setting_id');
            $table->bigInteger('category_id');
            $table->foreign('category_id')->references('category_id')->on('categories')->onDelete('cascade');
            $table->index(['category_id'], 'category_settings_category_id');

            $table->string('locale', 28)->default('');
            $table->string('setting_name', 255);
            $table->mediumText('setting_value')->nullable();

            $table->unique(['category_id', 'locale', 'setting_name'], 'category_settings_unique');
        });

        // Associations for categories and publications.
        Schema::create('publication_categories', function (Blueprint $table) {
            $table->comment('Associates publications (and thus submissions) with categories.');
            $table->bigIncrements('publication_category_id');
            $table->bigInteger('publication_id');
            $table->foreign('publication_id')->references('publication_id')->on('publications')->onDelete('cascade');
            $table->index(['publication_id'], 'publication_categories_publication_id');

            $table->bigInteger('category_id');
            $table->foreign('category_id')->references('category_id')->on('categories')->onDelete('cascade');
            $table->index(['category_id'], 'publication_categories_category_id');

            $table->unique(['publication_id', 'category_id'], 'publication_categories_id');
        });
    }
};
