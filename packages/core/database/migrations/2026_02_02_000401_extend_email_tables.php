<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('email_log', 'date_failed')) {
            Schema::table('email_log', function (Blueprint $table) {
                $table->datetime('date_failed')->nullable();
            });
        }

        if (! Schema::hasColumn('email_templates', 'restrict_to_user_groups')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->boolean('restrict_to_user_groups')->default(false);
            });
        }

        Schema::dropIfExists('email_template_user_groups');
        Schema::create('email_template_user_groups', function (Blueprint $table) {
            $table->comment('Links email templates to the user groups that may use them.');
            $table->bigInteger('email_id');
            $table->bigInteger('user_group_id');

            $table->primary(['email_id', 'user_group_id'], 'email_template_user_groups_primary');
            $table->index(['user_group_id'], 'email_template_user_groups_user_group_id');

            $table->foreign('email_id', 'email_template_user_groups_email_id')
                ->references('email_id')->on('email_templates')
                ->onDelete('cascade');
            $table->foreign('user_group_id', 'email_template_user_groups_group_id')
                ->references('user_group_id')->on('user_groups')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_template_user_groups');
        Schema::table('email_templates', fn (Blueprint $table) => $table->dropColumn('restrict_to_user_groups'));
        Schema::table('email_log', fn (Blueprint $table) => $table->dropColumn('date_failed'));
    }
};
