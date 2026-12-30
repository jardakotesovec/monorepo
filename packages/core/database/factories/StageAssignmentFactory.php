<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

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
