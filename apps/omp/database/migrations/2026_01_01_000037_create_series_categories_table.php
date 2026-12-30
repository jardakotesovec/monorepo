<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series_categories', function (Blueprint $table) {
            $table->comment('A list of relationships between series and category information.');
            $table->bigInteger('series_id');
            $table->foreign('series_id', 'series_categories_series_id')->references('series_id')->on('series')->onDelete('cascade');
            $table->index(['series_id'], 'series_categories_series_id');

            $table->bigInteger('category_id');
            $table->foreign('category_id', 'series_categories_category_id')->references('category_id')->on('categories')->onDelete('cascade');
            $table->index(['category_id'], 'series_categories_category_id');

            $table->unique(['series_id', 'category_id'], 'series_categories_id');
        });
    }
};
