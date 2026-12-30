<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_comments', function (Blueprint $table) {
            $table->bigInteger('user_comment_id')->autoIncrement()->comment('Primary key.');
            $table->bigInteger('user_id')->comment('ID of the user that made the comment.');
            $table->bigInteger('context_id')->comment('ID of the context (e.g., journal) the comment belongs to.');
            $table->bigInteger('publication_id')->comment('ID of the publication that the comment belongs to.');
            $table->text('comment_text')->comment('The comment text.');
            $table->boolean('is_approved')->default(false)->comment('Boolean indicating if the comment is approved.');
            $table->timestamps();

            $table->foreign('user_id')
                ->references('user_id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('publication_id')
                ->references('publication_id')
                ->on('publications')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('context_id')
                ->references(ApplicationDefinition::current()->context()->key)
                ->on(ApplicationDefinition::current()->context()->table)
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->index(['publication_id', 'context_id'], 'user_comments_publication_context');
        });

        Schema::create('user_comment_reports', function (Blueprint $table) {
            $table->bigInteger('user_comment_report_id')->autoIncrement()->comment('Primary key.');
            $table->bigInteger('user_comment_id')->comment('ID of the user comment that the reported was created for.');
            $table->bigInteger('user_id')->comment('ID of the user that made the report.');
            $table->text('note')->comment('Reason for the report.');
            $table->timestamps();

            $table->foreign('user_comment_id')
                ->references('user_comment_id')
                ->on('user_comments')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('user_id')
                ->references('user_id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->index(['user_comment_id'], 'user_comment_reports_user_comment_id');
        });

        Schema::create('user_comment_settings', function (Blueprint $table) {
            $table->bigInteger('user_comment_setting_id')->autoIncrement()->comment('Primary key.');
            $table->bigInteger('user_comment_id')->comment('ID of the user comment that the setting belongs to.');
            $table->string('locale', 14)->default('');
            $table->string('setting_name', 255);
            $table->longText('setting_value')->nullable();

            $table->foreign('user_comment_id')
                ->references('user_comment_id')
                ->on('user_comments')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->unique(['user_comment_id', 'locale', 'setting_name'], 'user_comment_settings_unique');
        });
    }
};
