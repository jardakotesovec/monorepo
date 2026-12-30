<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Review forms.
        if (! Schema::hasTable('review_forms')) {
            Schema::create('review_forms', function (Blueprint $table) {
                $table->comment('Review forms provide custom templates for peer reviews with several types of questions.');
                $table->bigInteger('review_form_id')->autoIncrement();
                $table->bigInteger('assoc_type');
                $table->bigInteger('assoc_id');
                $table->float('seq')->nullable();
                $table->smallInteger('is_active')->nullable();
            });
        }

        // Review form settings
        if (! Schema::hasTable('review_form_settings')) {
            Schema::create('review_form_settings', function (Blueprint $table) {
                $table->comment('More data about review forms, including localized content such as names.');
                $table->bigIncrements('review_form_setting_id');
                $table->bigInteger('review_form_id');
                $table->foreign('review_form_id', 'review_form_settings_review_form_id')->references('review_form_id')->on('review_forms')->onDelete('cascade');
                $table->index(['review_form_id'], 'review_form_settings_review_form_id');

                $table->string('locale', 28)->default('');
                $table->string('setting_name', 255);
                $table->mediumText('setting_value')->nullable();
                $table->string('setting_type', 6);

                $table->unique(['review_form_id', 'locale', 'setting_name'], 'review_form_settings_unique');
            });
        }

        // Review form elements.
        if (! Schema::hasTable('review_form_elements')) {
            Schema::create('review_form_elements', function (Blueprint $table) {
                $table->comment('Each review form element represents a single question on a review form.');
                $table->bigInteger('review_form_element_id')->autoIncrement();

                $table->bigInteger('review_form_id');
                $table->foreign('review_form_id', 'review_form_elements_review_form_id')->references('review_form_id')->on('review_forms')->onDelete('cascade');
                $table->index(['review_form_id'], 'review_form_elements_review_form_id');

                $table->float('seq')->nullable();
                $table->bigInteger('element_type')->nullable();
                $table->smallInteger('required')->nullable();
                $table->smallInteger('included')->nullable();
            });
        }

        // Review form element settings
        if (! Schema::hasTable('review_form_element_settings')) {
            Schema::create('review_form_element_settings', function (Blueprint $table) {
                $table->comment('More data about review form elements, including localized content such as question text.');
                $table->bigIncrements('review_form_element_setting_id');
                $table->bigInteger('review_form_element_id');
                $table->foreign('review_form_element_id', 'review_form_element_settings_review_form_element_id')->references('review_form_element_id')->on('review_form_elements')->onDelete('cascade');
                $table->index(['review_form_element_id'], 'review_form_element_settings_review_form_element_id');

                $table->string('locale', 28)->default('');
                $table->string('setting_name', 255);
                $table->mediumText('setting_value')->nullable();
                $table->string('setting_type', 6);

                $table->unique(['review_form_element_id', 'locale', 'setting_name'], 'review_form_element_settings_unique');
            });
        }
    }
};
