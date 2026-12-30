<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every settings table the same shape, so one mechanism can write all of
 * them: locale is '' when a value is not localized, a value is unique per owner,
 * locale and name, and the obsolete setting_type has a default. Types come from
 * the field definitions.
 */
return new class extends Migration
{
    private const NULLABLE_LOCALE = [
        'notification_settings',
        'review_assignment_settings',
        'review_round_author_response_settings',
        'review_round_settings',
    ];

    /** Table => owner key. */
    private const WITHOUT_UNIQUE = [
        'controlled_vocab_entry_settings' => 'controlled_vocab_entry_id',
        'review_round_author_response_settings' => 'response_id',
        'review_round_settings' => 'review_round_id',
    ];

    public function up(): void
    {
        foreach (self::NULLABLE_LOCALE as $table) {
            DB::table($table)->whereNull('locale')->update(['locale' => '']);
            Schema::table($table, fn (Blueprint $t) => $t->string('locale', 28)->default('')->change());
        }

        foreach (self::WITHOUT_UNIQUE as $table => $owner) {
            $this->dropDuplicates($table, $owner);
            Schema::whenTableDoesntHaveIndex($table, "{$table}_unique", fn (Blueprint $t) => $t->unique([$owner, 'locale', 'setting_name'], "{$table}_unique"));
        }

        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            if (str_ends_with($table, '_settings') && Schema::hasColumn($table, 'setting_type')) {
                Schema::table($table, fn (Blueprint $t) => $t->string('setting_type', 6)->default('string')->change());
            }
        }
    }

    /** Keeps the newest row, which is the one the application showed last. */
    private function dropDuplicates(string $table, string $owner): void
    {
        $id = Schema::getColumnListing($table)[0];

        $newest = DB::table($table)->selectRaw("max($id)")->groupBy($owner, 'locale', 'setting_name');

        DB::table($table)->whereNotIn($id, $newest)->pluck($id)->chunk(500)
            ->each(fn ($ids) => DB::table($table)->whereIn($id, $ids)->delete());
    }
};
