<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('highlights', function (Blueprint $table) {
            $table->comment('Highlights are featured items that can be presented to users, for example on the homepage.');
            $table->bigInteger('highlight_id')->autoIncrement();
            $table->bigInteger('context_id')->nullable();
            $table->foreign('context_id')->references(ApplicationDefinition::current()->context()->key)->on(ApplicationDefinition::current()->context()->table)->onDelete('cascade');
            $table->index(['context_id'], 'highlights_context_id');

            $table->bigInteger('sequence');
            $table->string('url', 2047);
        });

        Schema::create('highlight_settings', function (Blueprint $table) {
            $table->comment('More data about highlights, including localized properties like title and description.');
            $table->bigIncrements('highlight_setting_id');
            $table->bigInteger('highlight_id');
            $table->foreign('highlight_id')->references('highlight_id')->on('highlights')->onDelete('cascade');
            $table->index(['highlight_id'], 'highlight_settings_highlight_id');

            $table->string('locale', 28)->default('');
            $table->string('setting_name', 255);
            $table->mediumText('setting_value')->nullable();

            $table->unique(['highlight_id', 'locale', 'setting_name'], 'highlight_settings_unique');
        });
    }
};
