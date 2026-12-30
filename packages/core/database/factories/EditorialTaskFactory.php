<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** @extends Factory<EditorialTask> */
final class EditorialTaskFactory extends Factory
{
    protected $model = EditorialTask::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'stage_id' => WorkflowStage::first(),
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
