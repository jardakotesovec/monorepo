<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Casts\AsPaymentData;
use Pkp\Core\Models\OpenPayment;

return new class extends Migration
{
    public function up(): void
    {
        // The request that was paid. Unique, so one request can only be paid once.
        if (! Schema::hasColumn('completed_payments', 'queued_payment_id')) {
            Schema::table('completed_payments', function (Blueprint $table) {
                $table->unsignedBigInteger('queued_payment_id')->nullable()
                    ->comment('The request that was paid. It is gone from queued_payments then, therefore no foreign key.');
            });
        }
        Schema::whenTableDoesntHaveIndex('completed_payments', ['queued_payment_id'], fn (Blueprint $table) => $table->unique('queued_payment_id'));

        // What was only in the text payment_data, so that open payments can be listed.
        if (! Schema::hasColumn('queued_payments', 'context_id')) {
            Schema::table('queued_payments', function (Blueprint $table) {
                $table->bigInteger('context_id')->nullable();
            });
        }

        if (! Schema::hasColumn('queued_payments', 'user_id')) {
            Schema::table('queued_payments', function (Blueprint $table) {
                $table->bigInteger('user_id')->nullable();
            });
        }

        if (! Schema::hasColumn('queued_payments', 'payment_type')) {
            Schema::table('queued_payments', function (Blueprint $table) {
                $table->bigInteger('payment_type')->nullable();
            });
        }

        if (! Schema::hasColumn('queued_payments', 'assoc_id')) {
            Schema::table('queued_payments', function (Blueprint $table) {
                $table->bigInteger('assoc_id')->nullable();
            });
        }

        if (! Schema::hasColumn('queued_payments', 'date_announced')) {
            Schema::table('queued_payments', function (Blueprint $table) {
                $table->dateTime('date_announced')->nullable()->comment('When the user said that they have paid.');
            });
        }

        foreach (['context_id' => ['journals', 'journal_id'], 'user_id' => ['users', 'user_id']] as $column => [$owner, $key]) {
            Schema::whenTableDoesntHaveIndex('queued_payments', [$column], fn (Blueprint $table) => $table->index($column));

            if (! Schema::hasForeignKey('queued_payments', [$column])) {
                Schema::table('queued_payments', fn (Blueprint $table) => $table->foreign($column)->references($key)->on($owner)->cascadeOnDelete());
            }
        }

        DB::table('queued_payments')->orderBy('queued_payment_id')->select(['queued_payment_id', 'payment_data'])->each(function (object $row) {
            $data = new AsPaymentData()->get(new OpenPayment, 'payment_data', $row->payment_data, []);

            if ($data !== null) {
                DB::table('queued_payments')->where('queued_payment_id', $row->queued_payment_id)->update([
                    'context_id' => DB::table('journals')->where('journal_id', $data->contextId)->value('journal_id'),
                    'user_id' => DB::table('users')->where('user_id', $data->userId)->value('user_id'),
                    'payment_type' => $data->type->value,
                    'assoc_id' => $data->itemId,
                ]);
            }
        });

        // Paying by bank transfer is a part of the application, no longer a plugin.
        DB::table('plugin_settings')
            ->whereRaw('lower(plugin_name) = ?', ['manualpayment'])
            ->where('setting_name', 'manualInstructions')
            ->whereIn('context_id', DB::table('journals')->select('journal_id'))
            ->where('setting_value', '!=', '')
            ->orderBy('context_id')
            ->get(['context_id', 'setting_value'])
            ->each(fn (object $row) => DB::table('journal_settings')->updateOrInsert(
                ['journal_id' => $row->context_id, 'locale' => '', 'setting_name' => 'manualPaymentInstructions'],
                ['setting_value' => $row->setting_value],
            ));
    }

    public function down(): void
    {
        Schema::table('completed_payments', fn (Blueprint $table) => $table->dropUnique(['queued_payment_id']));
        Schema::table('completed_payments', fn (Blueprint $table) => $table->dropColumn('queued_payment_id'));
        Schema::table('queued_payments', function (Blueprint $table) {
            $table->dropForeign(['context_id']);
            $table->dropForeign(['user_id']);
        });
        Schema::table('queued_payments', fn (Blueprint $table) => $table->dropColumn(['context_id', 'user_id', 'payment_type', 'assoc_id', 'date_announced']));
    }
};
