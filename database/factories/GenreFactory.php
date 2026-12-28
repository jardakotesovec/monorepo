<?php

namespace Database\Factories;

use App\Enums\GenreCategory;
use App\Models\Genre;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Genre> */
final class GenreFactory extends Factory
{
    protected $model = Genre::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'seq' => 0,
            'enabled' => true,
            'category' => GenreCategory::Document,
            'entry_key' => fake()->unique()->lexify('GENRE??????'),
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
