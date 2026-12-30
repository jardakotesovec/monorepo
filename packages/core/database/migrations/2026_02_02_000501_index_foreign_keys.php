<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MySQL makes an index for every foreign key, PostgreSQL does not. Without them
 * it reads the whole table to find the affiliations of an author, to merge two
 * users or to delete a journal.
 */
return new class extends Migration
{
    private const array COLUMNS = [
        'author_affiliations' => ['author_id'],
        'credit_contributor_roles' => ['credit_role_id', 'contributor_role_id'],
        'edit_tasks' => ['created_by', 'started_by'],
        'invitations' => ['context_id'],
        'review_assignments' => ['last_modified_by_id'],
        'reviewer_suggestions' => ['approver_id', 'reviewer_id'],
        'submissions_fulltext' => ['publication_id'],
        'user_comment_reports' => ['user_id'],
        'user_comments' => ['user_id', 'context_id'],
    ];

    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $table => $columns) {
            $missing = array_filter($columns, fn (string $column) => ! Schema::hasIndex($table, [$column]));
            Schema::table($table, fn (Blueprint $blueprint) => array_map($blueprint->index(...), $missing));
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, fn (Blueprint $blueprint) => array_map(fn (string $column) => $blueprint->dropIndex([$column]), $columns));
        }
    }
};
