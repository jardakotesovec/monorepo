<?php

use App\Enums\WorkType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** See 2026_03_01_000002 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('submissions', fn (Blueprint $table) => $table->smallInteger('work_type')->nullable()->default(0)->change());

        // 3.2.0 had it in a setting. Later versions looked into the column, so that every edited volume became a monograph.
        foreach (WorkType::choices() as $type) {
            DB::table('submissions')->where('work_type', WorkType::Unknown->value)
                ->whereIn('submission_id', DB::table('submission_settings')->where(['setting_name' => 'workType', 'setting_value' => (string) $type->value])->select('submission_id'))
                ->update(['work_type' => $type->value]);
        }
    }
};
