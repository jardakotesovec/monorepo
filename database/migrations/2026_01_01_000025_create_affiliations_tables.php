<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('author_affiliations', function (Blueprint $table) {
            $table->comment('Author affiliations');
            $table->bigInteger('author_affiliation_id')->autoIncrement();
            $table->bigInteger('author_id');
            $table->string('ror')->nullable();

            $table->index(['ror'], 'author_affiliations_ror');
            $table->foreign('author_id')->references('author_id')->on('authors')->cascadeOnDelete();
        });

        Schema::create('author_affiliation_settings', function (Blueprint $table) {
            $table->comment('More data about author affiliations');
            $table->bigIncrements('author_affiliation_setting_id');
            $table->bigInteger('author_affiliation_id');
            $table->string('locale', 28)->default('');
            $table->string('setting_name', 255);
            $table->mediumText('setting_value')->nullable();

            $table->foreign('author_affiliation_id')
                ->references('author_affiliation_id')->on('author_affiliations')->cascadeOnDelete();
            $table->unique(['author_affiliation_id', 'locale', 'setting_name'], 'author_affiliation_settings_unique');
        });
    }
};
