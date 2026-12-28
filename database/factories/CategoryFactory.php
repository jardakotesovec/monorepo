<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Category> */
final class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'path' => fake()->unique()->slug(2),
            'title' => ['en' => fake()->words(2, true)],
        ];
    }
}
