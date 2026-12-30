<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\WorkflowStage;

/**
 * Journal managers work in every stage, but the role that every journal began
 * with had none, and nobody could change that. So the role was missing where
 * people are assigned to a submission.
 */
return new class extends Migration
{
    private const int MANAGER = 16;

    public function up(): void
    {
        $groups = DB::table('user_groups')
            ->join('user_group_settings', fn ($join) => $join->on('user_group_settings.user_group_id', '=', 'user_groups.user_group_id')
                ->where('setting_name', 'nameLocaleKey')->where('setting_value', 'default.groups.name.manager'))
            ->where('role_id', self::MANAGER)
            ->whereNotNull('context_id')
            ->whereNotExists(fn ($stages) => $stages->from('user_group_stage')->whereColumn('user_group_stage.user_group_id', 'user_groups.user_group_id'))
            ->distinct()
            ->pluck('context_id', 'user_groups.user_group_id');

        foreach ($groups as $group => $context) {
            DB::table('user_group_stage')->insert(array_map(
                fn (WorkflowStage $stage) => ['context_id' => $context, 'user_group_id' => $group, 'stage_id' => $stage->value],
                WorkflowStage::configurable(),
            ));
        }
    }
};
