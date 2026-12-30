<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\AutomaticAssignment;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** @extends Factory<AutomaticAssignment> */
final class AutomaticAssignmentFactory extends Factory
{
    protected $model = AutomaticAssignment::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Section)->getMorphClass(),
            'assoc_id' => Section::factory(),
            'context_id' => fn (array $attributes) => Section::find($attributes['assoc_id'])->context->id,
            'user_id' => User::factory(),
            'user_group_id' => fn (array $attributes) => UserGroup::factory()->state([
                'context_id' => $attributes['context_id'],
                'role_id' => Role::SectionEditor,
            ]),
        ];
    }

    public function forCategory(Category $category): self
    {
        return $this->state([
            'context_id' => $category->context_id,
            'assoc_type' => $category->getMorphClass(),
            'assoc_id' => $category->id,
        ]);
    }
}
