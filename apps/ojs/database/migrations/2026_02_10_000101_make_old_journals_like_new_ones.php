<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Upgrade\TableRepair;

/** What differs in the tables that only journals have, see 2026_02_10_000001 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issue_galleys', fn (Blueprint $table) => $table->string('label', 255)->nullable()->change());

        new TableRepair('publication_galleys')->foreignKey('submission_file_id', 'submission_files', 'submission_file_id', 'no action');
        new TableRepair('sections')->index(['review_form_id']);
    }
};
