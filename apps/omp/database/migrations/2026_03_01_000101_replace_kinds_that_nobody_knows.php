<?php

use App\Enums\WorkType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Version 3 treated them as a monograph. See 2026_03_01_000001 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('submissions')->whereNotIn('work_type', array_column(WorkType::cases(), 'value'))->update(['work_type' => WorkType::Unknown->value]);
    }
};
