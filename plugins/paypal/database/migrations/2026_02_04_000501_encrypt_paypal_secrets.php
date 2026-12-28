<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** The secrets of the journals at PayPal were stored as they are. */
return new class extends Migration
{
    public function up(): void
    {
        $this->change(fn (string $value) => $this->decrypt($value) === null ? Crypt::encrypt($value) : $value);
    }

    public function down(): void
    {
        $this->change(fn (string $value) => $this->decrypt($value) ?? $value);
    }

    /** @param Closure(string): string $to */
    private function change(Closure $to): void
    {
        $this->secrets()->get(['plugin_setting_id', 'setting_value'])->each(fn (object $row) => DB::table('plugin_settings')
            ->where('plugin_setting_id', $row->plugin_setting_id)
            ->update(['setting_value' => $to($row->setting_value)]));
    }

    private function secrets(): Builder
    {
        return DB::table('plugin_settings')->whereRaw('lower(plugin_name) = ?', ['paypalpayment'])
            ->where('setting_name', 'secret')->where('setting_value', '!=', '');
    }

    private function decrypt(string $value): ?string
    {
        try {
            return Crypt::decrypt($value);
        } catch (DecryptException) {
            return null;
        }
    }
};
