<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Casts\AsPaymentData;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Upgrade\TableRepair;

return new class extends Migration
{
    public function up(): void
    {
        // Text until now, as old versions wrote the revision behind the id: "75-1".
        if (! in_array(Schema::getColumnType('completed_payments', 'assoc_id'), ['bigint', 'int8'], true)) {
            DB::table('completed_payments')->where('assoc_id', 'like', '%-%')->pluck('assoc_id', 'completed_payment_id')
                ->each(fn (string $file, int $id) => DB::table('completed_payments')->where('completed_payment_id', $id)->update(['assoc_id' => (int) $file]));

            DB::getDriverName() === 'pgsql'
                ? DB::statement('ALTER TABLE completed_payments ALTER COLUMN assoc_id TYPE bigint USING assoc_id::bigint')
                : Schema::table('completed_payments', fn (Blueprint $table) => $table->bigInteger('assoc_id')->nullable()->change());
        }

        // The request that was paid. Unique, so one request can only be paid once.
        $this->add('completed_payments', 'queued_payment_id', fn (Blueprint $table) => $table->unsignedBigInteger('queued_payment_id')->nullable()
            ->comment('The request that was paid. It is gone from queued_payments then, therefore no foreign key.'));
        new TableRepair('completed_payments')->unique(['queued_payment_id']);

        // What was only in the text payment_data, so that open payments can be listed.
        foreach (['context_id', 'user_id', 'payment_type', 'assoc_id'] as $column) {
            $this->add('queued_payments', $column, fn (Blueprint $table) => $table->bigInteger($column)->nullable());
        }
        $this->add('queued_payments', 'date_announced', fn (Blueprint $table) => $table->dateTime('date_announced')->nullable()->comment('When the user said that they have paid.'));
        new TableRepair('queued_payments')
            ->index(['context_id'])->foreignKey('context_id', 'presses', 'press_id', 'cascade')
            ->index(['user_id'])->foreignKey('user_id', 'users', 'user_id', 'cascade');

        DB::table('queued_payments')->orderBy('queued_payment_id')->select(['queued_payment_id', 'date_created', 'expiry_date', 'payment_data'])->each(function (object $row) {
            $data = new AsPaymentData()->get(new OpenPayment, 'payment_data', $row->payment_data, []);

            DB::table('queued_payments')->where('queued_payment_id', $row->queued_payment_id)->update([
                // Version 3 made one whenever somebody opened the link to a file, and kept them all. Now they end like new ones.
                'expiry_date' => $row->expiry_date ?? Date::parse($row->date_created)->addDays(30)->toDateString(),
                ...$data === null ? [] : [
                    'context_id' => DB::table('presses')->where('press_id', $data->contextId)->value('press_id'),
                    'user_id' => DB::table('users')->where('user_id', $data->userId)->value('user_id'),
                    'payment_type' => $data->type->value,
                    'assoc_id' => $data->itemId,
                ],
            ]);
        });

        // Paying by bank transfer is a part of the application, no longer a plugin.
        DB::table('plugin_settings')
            ->whereRaw('lower(plugin_name) = ?', ['manualpayment'])
            ->where('setting_name', 'manualInstructions')
            ->whereIn('context_id', DB::table('presses')->select('press_id'))
            ->where('setting_value', '!=', '')
            ->get(['context_id', 'setting_value'])
            ->each(fn (object $row) => DB::table('press_settings')->updateOrInsert(
                ['press_id' => $row->context_id, 'locale' => '', 'setting_name' => 'manualPaymentInstructions'],
                ['setting_value' => $row->setting_value],
            ));

        // Version 3 sold files also where payments are not enabled. Those who did go on.
        DB::table('submissions')->whereIn('submission_id', DB::table('submission_files')->select('submission_id')->whereNotNull('direct_sales_price')->whereNotIn('direct_sales_price', ['', '0']))
            ->distinct()->pluck('context_id')
            ->each(fn (int $id) => DB::table('press_settings')->updateOrInsert(['press_id' => $id, 'locale' => '', 'setting_name' => 'paymentsEnabled'], ['setting_value' => '1']));
    }

    /** MySQL cannot undo a migration that was interrupted, so this one can run again. */
    private function add(string $table, string $column, Closure $add): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $add);
        }
    }

    public function down(): void
    {
        Schema::table('completed_payments', fn (Blueprint $table) => $table->dropUnique(['queued_payment_id']));
        Schema::table('completed_payments', fn (Blueprint $table) => $table->dropColumn('queued_payment_id'));
        Schema::table('completed_payments', fn (Blueprint $table) => $table->string('assoc_id', 16)->nullable()->change());
        Schema::table('queued_payments', function (Blueprint $table) {
            $table->dropForeign(['context_id']);
            $table->dropForeign(['user_id']);
        });
        Schema::table('queued_payments', fn (Blueprint $table) => $table->dropColumn(['context_id', 'user_id', 'payment_type', 'assoc_id', 'date_announced']));
    }
};
