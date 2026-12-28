<?php

namespace Database\Factories;

use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StageAssignment> */
final class StageAssignmentFactory extends Factory
{
    protected $model = StageAssignment::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'user_id' => User::factory(),
            'user_group_id' => fn (array $attributes) => UserGroup::factory()
                ->inStages()
                ->state(['context_id' => Submission::find($attributes['submission_id'])->context_id]),
            'date_assigned' => now(),
        ];
    }

    /** The user has the role, without which an assignment gives no access. */
    public function configure(): self
    {
        return $this->afterCreating(function (StageAssignment $assignment) {
            $assignment->user->memberships()->firstOrCreate(['user_group_id' => $assignment->user_group_id], ['date_start' => now()]);
        });
    }
}
