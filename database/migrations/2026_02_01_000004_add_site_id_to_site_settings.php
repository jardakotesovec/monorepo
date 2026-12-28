<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The only settings table that did not name its owner. Now all of them work alike. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'site_id')) {
            Schema::table('site_settings', function (Blueprint $table) {
                $table->unsignedBigInteger('site_id')->nullable();
            });
        }

        DB::table('site_settings')->update(['site_id' => DB::table('site')->value('site_id')]);

        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('site_id')->nullable(false)->change();

            if (! Schema::hasForeignKey('site_settings', ['site_id'])) {
                $table->foreign('site_id')->references('site_id')->on('site')->cascadeOnDelete();
            }
        });

        Schema::whenTableDoesntHaveIndex('site_settings', 'site_settings_site_unique', fn (Blueprint $table) => $table
            ->unique(['site_id', 'locale', 'setting_name'], 'site_settings_site_unique'));
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropForeign(['site_id']);
            $table->dropUnique('site_settings_site_unique');
            $table->dropColumn('site_id');
        });
    }
};
