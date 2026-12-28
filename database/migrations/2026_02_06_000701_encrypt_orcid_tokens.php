<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** The tokens that people gave the journal to write to their ORCID records were readable in the database. */
return new class extends Migration
{
    private const array SETTINGS = ['orcidAccessToken', 'orcidRefreshToken', 'orcidEmailToken'];

    public function up(): void
    {
        foreach (['author_settings' => 'author_id', 'user_settings' => 'user_id'] as $table => $id) {
            foreach (self::SETTINGS as $name) {
                DB::table($table)->where('setting_name', $name)->whereNotNull('setting_value')->where('setting_value', '!=', '')
                    ->select([$id, 'setting_value'])
                    ->chunkById(500, function ($rows) use ($table, $id, $name) {
                        foreach ($rows as $row) {
                            if (! $this->isEncrypted($row->setting_value)) {
                                DB::table($table)->where($id, $row->$id)->where('setting_name', $name)
                                    ->update(['setting_value' => Crypt::encrypt($row->setting_value)]);
                            }
                        }
                    }, $id);
            }
        }
    }

    public function down(): void
    {
        // Both kinds are told apart by isEncrypted(), so doing it again does no harm.
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decrypt($value);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
};
