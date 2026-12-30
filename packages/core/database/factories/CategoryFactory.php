<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;

/** @extends Factory<Category> */
final class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'path' => fake()->unique()->slug(2),
            'title' => ['en' => fake()->words(2, true)],
        ];
    }
}
