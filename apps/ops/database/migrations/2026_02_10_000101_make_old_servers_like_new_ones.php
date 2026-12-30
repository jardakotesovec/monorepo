<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Upgrade\TableRepair;

/** What differs in the tables that only servers have, see 2026_02_10_000001 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servers', fn (Blueprint $table) => $table->float('seq')->default(0)->change());
        Schema::table('submissions', fn (Blueprint $table) => $table->bigInteger('stage_id')->default(WorkflowStage::Production->value)->change());

        // In MySQL a server that was installed with 3.4 or later has short ones. The upgrade from 3.3 made them longer.
        foreach (['server_settings', 'section_settings', 'publication_galley_settings'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->mediumText('setting_value')->nullable()->change());
        }

        // In MySQL they were tinyint.
        Schema::table('servers', fn (Blueprint $table) => $table->smallInteger('enabled')->default(1)->comment('Controls whether or not the server is considered "live" and will appear on the website. (Note that disabled servers may still be accessible, but only if the user knows the URL.)')->change());
        Schema::table('publications', fn (Blueprint $table) => $table->smallInteger('status')->default(1)->change());
        Schema::table('publication_galleys', fn (Blueprint $table) => $table->smallInteger('is_approved')->default(0)->change());
        Schema::table('sections', function (Blueprint $table) {
            foreach (['abstracts_not_required', 'editor_restricted', 'hide_author', 'hide_title', 'is_inactive', 'meta_indexed'] as $column) {
                $table->smallInteger($column)->default(0)->change();
            }
        });

        // Copied from journals and never used: a server has neither subscriptions nor reviews.
        new TableRepair('publications')->dropColumn('access_status');
        new TableRepair('sections')->dropColumn('meta_reviewed')->dropColumn('review_form_id');

        new TableRepair('publications')->foreignKey('section_id', 'sections', 'section_id', 'set null');
        new TableRepair('publication_galleys')->foreignKey('submission_file_id', 'submission_files', 'submission_file_id', 'no action');
        new TableRepair('publication_galley_settings')->foreignKey('galley_id', 'publication_galleys', 'galley_id', 'cascade');
        new TableRepair('review_rounds')->foreignKey('publication_id', 'publications', 'publication_id', 'no action')->index(['publication_id']);

        // The upgrade tools make these tables anew, without indexes, when they had to begin a second time.
        new TableRepair('review_form_settings')->index(['review_form_id'], 'review_form_settings_review_form_id');
        new TableRepair('review_form_elements')->index(['review_form_id'], 'review_form_elements_review_form_id');
        new TableRepair('review_form_element_settings')->index(['review_form_element_id'], 'review_form_element_settings_review_form_element_id');
    }
};
