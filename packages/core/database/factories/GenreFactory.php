<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Genre;

/** @extends Factory<Genre> */
final class GenreFactory extends Factory
{
    protected $model = Genre::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'seq' => 0,
            'enabled' => true,
            'category' => GenreCategory::Document,
            'entry_key' => fake()->unique()->lexify('GENRE??????'),
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
