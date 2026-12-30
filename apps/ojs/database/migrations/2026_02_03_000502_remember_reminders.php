<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** So that nobody is told the same thing twice. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('subscriptions', 'date_reminded')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->date('date_reminded')->nullable()->comment('The day that the last reminder about the end was for.');
            });
        }

        if (! Schema::hasColumn('issues', 'date_open_access_notified')) {
            Schema::table('issues', function (Blueprint $table) {
                $table->dateTime('date_open_access_notified')->nullable()->comment('When readers were told that the issue is open access now.');
            });
        }
    }

    public function down(): void
    {
        Schema::table('issues', fn (Blueprint $table) => $table->dropColumn('date_open_access_notified'));
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn('date_reminded'));
    }
};
