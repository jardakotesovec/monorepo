<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\AutomaticAssignment;
use App\Models\Category;
use App\Models\Section;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AutomaticAssignment> */
final class AutomaticAssignmentFactory extends Factory
{
    protected $model = AutomaticAssignment::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Section)->getMorphClass(),
            'assoc_id' => Section::factory(),
            'context_id' => fn (array $attributes) => Section::find($attributes['assoc_id'])->journal_id,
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
