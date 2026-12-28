<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Databases installed from a 3.6 development version can miss late additions to the 3.6 schema. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('review_round_author_responses', 'date_confirmed')) {
            Schema::table('review_round_author_responses', function (Blueprint $table) {
                $table->dateTime('date_confirmed')->nullable()->comment('Date the author response was confirmed by editor.');
            });
        }

        if (! Schema::hasColumn('review_round_author_responses', 'date_reverted')) {
            Schema::table('review_round_author_responses', function (Blueprint $table) {
                $table->dateTime('date_reverted')->nullable()->comment('Date the author response was reverted from confirmed to not confirmed.');
            });
        }
    }
};
