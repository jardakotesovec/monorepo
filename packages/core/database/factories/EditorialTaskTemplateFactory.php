<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTaskTemplate;

/** @extends Factory<EditorialTaskTemplate> */
final class EditorialTaskTemplateFactory extends Factory
{
    protected $model = EditorialTaskTemplate::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'stage_id' => WorkflowStage::first(),
            'type' => EditorialTaskType::Discussion,
            'include' => false,
            'restrict_to_user_groups' => false,
            'title' => ['en' => fake()->sentence(3)],
            'description' => ['en' => '<p>'.fake()->sentence().'</p>'],
        ];
    }
}
