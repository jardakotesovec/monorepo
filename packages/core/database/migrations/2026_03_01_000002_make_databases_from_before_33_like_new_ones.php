<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Upgrade\TableRepair;

/** What 2026_02_10_000001 does for later ones, for a database that began with version 3.2 or earlier. */
return new class extends Migration
{
    public function up(): void
    {
        $this->fillGaps();
        $this->correctColumns();
        $this->correctTypes();
        // A file could be in one round only.
        new TableRepair('review_round_files')->index(['submission_file_id'])->dropUnique(['submission_file_id']);
        new TableRepair('library_files')->index(['context_id']);
        new TableRepair('subeditor_submission_group')->dropIndex(['assoc_type', 'assoc_id'])->index(['assoc_id', 'assoc_type']);
        new TableRepair('publication_settings')->indexOfValues(['indexingState', 'medra::registeredDoi', 'datacite::registeredDoi', 'pub-id::publisher-id']);
        $this->catchUpWithNumbers();
    }

    private function fillGaps(): void
    {
        DB::table('citations')->whereNull('raw_citation')->update(['raw_citation' => '']);
        DB::table('submission_comments')->whereNull('comment_title')->update(['comment_title' => '']);
        // An editor of nothing in particular.
        DB::table('subeditor_submission_group')->whereNull('assoc_type')->delete();
    }

    private function correctColumns(): void
    {
        Schema::table('citations', fn (Blueprint $table) => $table->text('raw_citation')->change());
        Schema::table('edit_tasks', fn (Blueprint $table) => $table->smallInteger('stage_id')->change());
        Schema::table('email_templates', fn (Blueprint $table) => $table->bigInteger('context_id')->change());
        Schema::table('review_assignments', fn (Blueprint $table) => $table->smallInteger('stage_id')->change());
        Schema::table('subeditor_submission_group', fn (Blueprint $table) => $table->bigInteger('assoc_type')->change());
        Schema::table('submission_comments', fn (Blueprint $table) => $table->text('comment_title')->change());
        Schema::table('submission_settings', fn (Blueprint $table) => $table->mediumText('setting_value')->nullable()->change());

        Schema::whenTableDoesntHaveColumn('site', 'original_style_file_name', fn (Blueprint $table) => $table->string('original_style_file_name', 255)->nullable());
        Schema::whenTableDoesntHaveColumn('submissions', 'work_type', fn (Blueprint $table) => $table->smallInteger('work_type')->nullable()->default(0));
    }

    private function correctTypes(): void
    {
        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            // Nobody reads it any more, and it can be large.
            if ($table === 'metrics_old') {
                continue;
            }

            $isWrong = fn (array $column): bool => match ($column['type']) {
                // A tinyint(1) is a boolean.
                'tinyint', 'tinyint(4)' => true,
                'timestamp without time zone' => true,
                'integer', 'int', 'int(11)' => $column['auto_increment'],
                default => false,
            };

            Schema::table($table, fn (Blueprint $blueprint) => array_map(
                fn (array $column) => $this->correct($blueprint, $column),
                array_filter(Schema::getColumns($table), $isWrong),
            ));
        }
    }

    /** @param array{name: string, type: string, type_name: string, nullable: bool, default: ?string, auto_increment: bool, comment: ?string} $column */
    private function correct(Blueprint $table, array $column): void
    {
        $corrected = match (true) {
            $column['auto_increment'] => $table->bigInteger($column['name'])->autoIncrement(),
            // Fractions of a second, which are not in any date that version 3 wrote.
            $column['type_name'] === 'timestamp' => $table->dateTime($column['name']),
            default => $table->smallInteger($column['name']),
        };

        $corrected->nullable($column['nullable'])->change();

        // Without a default MariaDB says NULL as a word.
        if (is_numeric($column['default'])) {
            $corrected->default((int) $column['default']);
        }

        if ($column['comment'] !== null) {
            $corrected->comment($column['comment']);
        }
    }

    /**
     * The upgrade to 3.2 gave the galleys a table with a counter that began at 1 in PostgreSQL. The next galley would get a
     * number that is there already, and nobody could make one. A database that was copied from MySQL can have more of these.
     */
    private function catchUpWithNumbers(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            foreach (Schema::getColumns($table) as ['name' => $column, 'default' => $default]) {
                if (preg_match("/^nextval\('([^']+)'::regclass\)$/", $default ?? '', $counter) === 1) {
                    $last = DB::table($table)->max($column) ?? 0;
                    DB::select('select setval(?::regclass, ?) where ? > coalesce(pg_sequence_last_value(?::regclass), 0)', [$counter[1], $last, $last, $counter[1]]);
                }
            }
        }
    }
};
