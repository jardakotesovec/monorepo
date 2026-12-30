<?php

use App\Enums\RelationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Version 3 also knew "submitted to a journal", which its forms had not offered for a long time. */
return new class extends Migration
{
    private const string SUBMITTED = '2';

    public function up(): void
    {
        DB::table('publication_settings')
            ->where('setting_name', 'relationStatus')->where('setting_value', self::SUBMITTED)
            ->update(['setting_value' => (string) RelationStatus::NotPublished->value]);
    }
};
