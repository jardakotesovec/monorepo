<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Enums\PublicationStatus;

/** The search index had texts of all versions, also of those that are not published. */
return new class extends Migration
{
    public function up(): void
    {
        // TEXT holds 64 KB in MySQL, which is too short for an article.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('submissions_fulltext', fn (Blueprint $table) => $table->mediumText('body')->change());
        }

        DB::table('submissions_fulltext')->whereNotIn('publication_id', DB::table('publications')
            ->join('submissions', 'submissions.current_publication_id', 'publications.publication_id')
            ->where('publications.status', PublicationStatus::Published)
            ->select('publications.publication_id'))->delete();
    }
};
