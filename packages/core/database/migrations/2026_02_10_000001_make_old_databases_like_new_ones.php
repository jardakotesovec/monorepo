<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Upgrade\TableRepair;

/**
 * A database that began with version 3.3, 3.4 or 3.5 differs from one that was installed today: columns are shorter or
 * lack a default, keys do something else when a row is deleted, indexes are missing. Here they become equal. The tables of
 * a journal, press or server have a migration of their own.
 *
 * packages/core/tests/upgrade/run.sh compares them.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->correctColumns();
        $this->widenNumbers();
        $this->clearWordForNothing();
        $this->correctForeignKeys();
        $this->correctIndexes();
    }

    private function correctColumns(): void
    {
        Schema::table('citations', fn (Blueprint $table) => $table->bigInteger('publication_id')->change());
        Schema::table('edit_decisions', fn (Blueprint $table) => $table->smallInteger('round')->nullable()->change());
        Schema::table('email_templates', fn (Blueprint $table) => $table->string('email_key', 255)->change());
        DB::table('email_templates_default_data')->whereNull('name')->update(['name' => DB::raw('email_key')]);
        Schema::table('email_templates_default_data', function (Blueprint $table) {
            $table->string('email_key', 255)->change();
            $table->string('name', 255)->change();
            $table->string('subject', 255)->change();
        });
        Schema::table('notes', fn (Blueprint $table) => $table->bigInteger('user_id')->nullable()->change());
        Schema::table('publications', fn (Blueprint $table) => $table->dateTime('created_at')->useCurrent()->change());
        Schema::table('rors', fn (Blueprint $table) => $table->string('display_locale', 28)->change());
        Schema::table('site', fn (Blueprint $table) => $table->string('installed_locales', 1024)->default('en')->change());

        // Here the new ones follow the old ones, whose rows can be without a value, as in every other table of settings.
        foreach (['notification_settings', 'notification_subscription_settings'] as $settings) {
            Schema::table($settings, fn (Blueprint $table) => $table->mediumText('setting_value')->nullable()->change());
        }

        if (! Schema::hasColumn('review_assignments', 'request_resent')) {
            Schema::table('review_assignments', fn (Blueprint $table) => $table->smallInteger('request_resent')->default(0));
        }

        // The upgrade to 3.6 meant to delete it, and did not. Nothing was ever stored there.
        new TableRepair('edit_tasks')->dropColumn('status');
        // Since version 3.3 the language is one of the submission.
        new TableRepair('publications')->dropColumn('locale');
    }

    /** In MySQL the numbers that order a list had two decimals and six places before the point. */
    private function widenNumbers(): void
    {
        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            foreach (Schema::getColumns($table) as $column) {
                if ($column['type'] === 'double(8,2)') {
                    Schema::table($table, function (Blueprint $blueprint) use ($column) {
                        $number = $blueprint->float($column['name'])->nullable($column['nullable'])->change();
                        // Without a default MariaDB says NULL as a word.
                        is_numeric($column['default']) && $number->default((float) $column['default']);
                    });
                }
            }
        }
    }

    /** MariaDB says NULL as a word where a column has no default. The upgrade to 3.5 made that word the default of languages. */
    private function clearWordForNothing(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        $columns = DB::table('information_schema.columns')->where('table_schema', DB::getDatabaseName())->where('column_default', "'NULL'")
            ->get(['table_name as table', 'column_name as name']);

        foreach ($columns as $column) {
            DB::statement("alter table `$column->table` alter column `$column->name` set default null");
            DB::table($column->table)->where($column->name, 'NULL')->update([$column->name => null]);
        }
    }

    private function correctForeignKeys(): void
    {
        $context = ApplicationDefinition::current()->context();

        new TableRepair('dois')->foreignKey('context_id', $context->table, $context->key, 'cascade');
        new TableRepair('edit_decisions')->foreignKey('review_round_id', 'review_rounds', 'review_round_id', 'cascade');
        new TableRepair('email_log')->foreignKey('sender_id', 'users', 'user_id', 'set null');
        new TableRepair('review_rounds')->foreignKey('submission_id', 'submissions', 'submission_id', 'no action');
        new TableRepair('site')->foreignKey('redirect_context_id', $context->table, $context->key, 'set null');
    }

    private function correctIndexes(): void
    {
        new TableRepair('authors')->index(['publication_id']);
        new TableRepair('category_settings')->index(['category_id']);
        new TableRepair('controlled_vocab_entries')->index(['controlled_vocab_id']);
        new TableRepair('event_log_settings')->unique(['log_id', 'setting_name', 'locale']);
        new TableRepair('invitations')->index(['status', 'context_id', 'user_id', 'type'])->dropIndex(['status', 'context_id', 'user_id']);
        new TableRepair('notification_settings')->index(['notification_id']);
        new TableRepair('publication_settings')->index(['publication_id']);
        new TableRepair('review_form_responses')->index(['review_form_element_id']);
        new TableRepair('site')->index(['redirect_context_id']);
        new TableRepair('submissions')->index(['current_publication_id']);
        new TableRepair('user_group_settings')->index(['user_group_id']);

        // The names that would be made from these columns are too long.
        $visit = ['load_id', 'context_id', 'ip'];
        new TableRepair('usage_stats_total_temporary_records')->index([...$visit, 'user_agent', 'canonical_url'], 'ust_load_id_context_id_ip_ua_url')->dropIndex($visit);
        new TableRepair('usage_stats_unique_item_investigations_temporary_records')->index([...$visit, 'user_agent'], 'usii_load_id_context_id_ip_ua')->dropIndex($visit);
        new TableRepair('usage_stats_unique_item_requests_temporary_records')->index([...$visit, 'user_agent'], 'usir_load_id_context_id_ip_ua')->dropIndex($visit);
    }
};
