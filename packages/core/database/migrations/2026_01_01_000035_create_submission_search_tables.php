<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions_fulltext', function (Blueprint $table) {
            $table->comment('Fulltext search index for submission content');

            $table->bigInteger('submissions_fulltext_id')->autoIncrement();

            $table->bigInteger('submission_id');
            $table->foreign('submission_id')->references('submission_id')->on('submissions')->onDelete('cascade');

            $table->bigInteger('publication_id');
            $table->foreign('publication_id')->references('publication_id')->on('publications')->onDelete('cascade');

            $table->string('locale', 28);

            $table->text('title');
            $table->text('abstract');
            $table->text('body');
            $table->text('authors');

            $table->fulltext(['title', 'abstract', 'body', 'authors']);
            $table->fulltext(['title']);
            $table->fulltext(['abstract']);
            $table->fulltext(['body']);
            $table->fulltext(['authors']);

            $table->unique(['submission_id', 'publication_id', 'locale']);
        });
    }
};
