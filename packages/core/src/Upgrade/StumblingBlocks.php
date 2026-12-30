<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Pkp\Core\Enums\Role;

/**
 * What stops the code of version 3.6 in the middle of LegacyStep, from where it cannot go on. That code is frozen, so
 * these rows and keys are corrected before it begins. What it finds and names itself is not here.
 */
final class StumblingBlocks
{
    /** For a column that needs a day. */
    private const string NO_DAY = '1970-01-02 00:00:00';

    public function remove(): void
    {
        $this->removeZeroDates();
        $this->leaveMyIsam();
        $this->nameKeysOfUsers();
        $this->nameLanguages();
        $this->listLanguages();
        $this->dateVersions();
        $this->makeAuthors();
    }

    /**
     * MySQL once took 0000-00-00 and 2015-00-00 for days. Now it refuses to change a table that has one. The first means
     * that there is none, and of the second the year is kept.
     */
    private function removeZeroDates(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            foreach (Schema::getColumns($table) as ['name' => $name, 'type_name' => $type, 'nullable' => $isNullable]) {
                if (! in_array($type, ['date', 'datetime', 'timestamp'], true)) {
                    continue;
                }

                $column = DB::getQueryGrammar()->wrap($name);
                DB::table($table)->whereRaw("year($column) = 0")->update([$name => $isNullable ? null : self::NO_DAY]);
                DB::table($table)->whereRaw("(month($column) = 0 or dayofmonth($column) = 0)")->update([
                    $name => DB::raw("concat_ws('-', year($column), greatest(month($column), 1), greatest(dayofmonth($column), 1))"),
                ]);
            }
        }
    }

    /** Before MySQL 5.5 tables had no foreign keys, and moving the database has not changed that. 3.6 refuses them without a name. */
    private function leaveMyIsam(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        $tables = DB::table('information_schema.tables')->where('table_schema', DB::getDatabaseName())->where('engine', 'MyISAM')->pluck('table_name as name');

        foreach ($tables as $table) {
            DB::statement("alter table `$table` engine=InnoDB, row_format=dynamic");
        }
    }

    /** Databases from before 3.2 have a unique index in PostgreSQL where 3.4 wants to drop a constraint. */
    private function nameKeysOfUsers(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach (['username', 'email'] as $column) {
            $isConstraint = DB::table('pg_constraint')->whereRaw("conrelid = 'users'::regclass")->where('conname', "users_$column")->exists();

            // Since 3.4 it is an index again, of the name in small letters.
            if (! $isConstraint && Schema::hasIndex('users', [$column], 'unique')) {
                DB::statement("alter table users add constraint users_$column unique using index users_$column");
            }
        }
    }

    /** It wants a language for each submission: that of its version, or the main one of the journal, press or server. */
    private function nameLanguages(): void
    {
        $submissions = DB::table('submissions')->where(fn (Builder $query) => $query->whereNull('locale')->orWhere('locale', ''));

        if ($submissions->clone()->doesntExist()) {
            return;
        }

        if (Schema::hasColumn('publications', 'locale')) {
            $submissions->clone()->update(['locale' => DB::table('publications')->whereColumn('publications.publication_id', 'submissions.current_publication_id')->select('locale')]);
        }

        [$contexts, $key] = $this->contexts();
        $submissions->clone()->update(['locale' => DB::table($contexts)->whereColumn("$contexts.$key", 'submissions.context_id')->select('primary_locale')]);
    }

    /** It adds to these two lists of each context, and does not know what to do without them. */
    private function listLanguages(): void
    {
        [$contexts, $key, $settings] = $this->contexts();
        $type = Schema::hasColumn($settings, 'setting_type') ? ['setting_type' => 'object'] : [];

        foreach (DB::table($contexts)->pluck('primary_locale', $key) as $context => $language) {
            foreach (['supportedFormLocales', 'supportedSubmissionLocales'] as $name) {
                $row = [$key => $context, 'setting_name' => $name];
                $stored = DB::table($settings)->where($row)->value('setting_value');

                if (! is_array(json_decode($stored ?? '', true))) {
                    $list = @unserialize($stored ?? '', ['allowed_classes' => false]) ?: [$language];
                    // Interrupted between the two, the next try would know nothing of the languages.
                    DB::transaction(function () use ($settings, $row, $type, $list) {
                        DB::table($settings)->where($row)->delete();
                        DB::table($settings)->insert([...$row, ...$type, 'locale' => '', 'setting_value' => json_encode(array_values((array) $list))]);
                    });
                }
            }
        }
    }

    /** @return array{string, string, string} table, key and table of settings. OPS had other names for them until 3.3 */
    private function contexts(): array
    {
        $table = collect(Schema::getTableListing(Schema::getCurrentSchemaName(), false))
            ->firstOrFail(fn (string $table) => Schema::hasColumns($table, ['path', 'primary_locale']));
        $name = Str::singular($table);

        return [$table, "{$name}_id", "{$name}_settings"];
    }

    /**
     * An editor who has submitted a work could be its author with the role of an editor. 3.6 asks which kind of author
     * somebody is, and has no answer for them.
     */
    private function makeAuthors(): void
    {
        // Only a prerelease of 3.6 is without it.
        if (! Schema::hasColumn('authors', 'user_group_id')) {
            return;
        }

        $contexts = DB::table('publications')->join('submissions', 'submissions.submission_id', '=', 'publications.submission_id')
            ->whereColumn('publications.publication_id', 'authors.publication_id')->select('submissions.context_id');
        $roles = DB::table('user_groups')->where('role_id', Role::Author->value)->where('user_groups.context_id', $contexts);

        DB::table('authors')
            ->whereNotExists($roles->clone()->whereColumn('user_groups.user_group_id', 'authors.user_group_id'))
            ->whereExists($roles)
            ->update(['user_group_id' => $roles->clone()->selectRaw('min(user_groups.user_group_id)')]);
    }

    /**
     * Every version gets a day on which it was made: the first one that of the submission, the others that of their last
     * change. Drafts have no such day since 3.4, and nor have some that were imported. That of drafts is taken away again
     * by 2026_02_10_000002.
     */
    private function dateVersions(): void
    {
        $submissions = DB::table('submissions')->whereNull('date_submitted');

        foreach (['last_modified', 'date_last_activity'] as $column) {
            $submissions->clone()->update(['date_submitted' => DB::raw($column)]);
        }

        $submissions->clone()->update(['date_submitted' => now()]);

        DB::table('publications')->whereNull('last_modified')->update(['last_modified' => DB::table('submissions')
            ->whereColumn('submissions.submission_id', 'publications.submission_id')->select('date_submitted')]);
        // Those of a submission that is gone.
        DB::table('publications')->whereNull('last_modified')->update(['last_modified' => now()]);
    }
}
