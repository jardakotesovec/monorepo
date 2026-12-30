<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserGroup;

/** @extends Factory<UserGroup> */
final class UserGroupFactory extends Factory
{
    protected $model = UserGroup::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'role_id' => Role::Manager,
            'permit_settings' => fn (array $attributes) => $attributes['role_id'] === Role::Manager,
            'name' => ['en' => fake()->jobTitle()],
        ];
    }

    /** Works in these stages, by default in all. */
    public function inStages(WorkflowStage ...$stages): self
    {
        return $this->afterCreating(function (UserGroup $group) use ($stages) {
            foreach ($stages ?: WorkflowStage::configurable() as $stage) {
                $group->stages()->create(['context_id' => $group->context_id, 'stage_id' => $stage]);
            }
        });
    }
}
