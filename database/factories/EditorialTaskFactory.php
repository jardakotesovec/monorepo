<?php

namespace Database\Factories;

use App\Enums\EditorialTaskType;
use App\Enums\WorkflowStage;
use App\Models\EditorialTask;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EditorialTask> */
final class EditorialTaskFactory extends Factory
{
    protected $model = EditorialTask::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'stage_id' => WorkflowStage::Submission,
            'type' => EditorialTaskType::Discussion,
            'title' => fake()->sentence(3),
            'created_by' => User::factory(),
        ];
    }

    public function task(): self
    {
        return $this->state(['type' => EditorialTaskType::Task, 'date_due' => now()->addWeek()->startOfDay()]);
    }

    public function withParticipant(User $user, bool $responsible = false): self
    {
        return $this->afterCreating(fn (EditorialTask $task) => $task->participants()->create(['user_id' => $user->id, 'is_responsible' => $responsible]));
    }
}
