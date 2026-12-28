<?php

namespace Database\Factories;

use App\Enums\EditorialTaskType;
use App\Enums\WorkflowStage;
use App\Models\EditorialTaskTemplate;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EditorialTaskTemplate> */
final class EditorialTaskTemplateFactory extends Factory
{
    protected $model = EditorialTaskTemplate::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'stage_id' => WorkflowStage::Submission,
            'type' => EditorialTaskType::Discussion,
            'include' => false,
            'restrict_to_user_groups' => false,
            'title' => ['en' => fake()->sentence(3)],
            'description' => ['en' => '<p>'.fake()->sentence().'</p>'],
        ];
    }
}
