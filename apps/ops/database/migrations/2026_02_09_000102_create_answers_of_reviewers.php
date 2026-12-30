<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** OPS 3.2 had no reviews. Later versions created the other tables of reviews for it, but not this one. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('review_form_responses')) {
            return;
        }

        Schema::create('review_form_responses', function (Blueprint $table) {
            $table->comment('Each review form response records a reviewer\'s answer to a review form element associated with a peer review.');
            $table->bigIncrements('review_form_response_id');
            $table->bigInteger('review_form_element_id')->index('review_form_responses_review_form_element_id');
            $table->foreign('review_form_element_id')->references('review_form_element_id')->on('review_form_elements')->onDelete('cascade');
            $table->bigInteger('review_id')->index('review_form_responses_review_id');
            $table->foreign('review_id')->references('review_id')->on('review_assignments')->onDelete('cascade');
            $table->string('response_type', 6)->nullable();
            $table->text('response_value')->nullable();
            $table->index(['review_form_element_id', 'review_id'], 'review_form_responses_unique');
        });
    }
};
