<?php

namespace Database\Factories;

use App\Models\Highlight;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Highlight> */
final class HighlightFactory extends Factory
{
    protected $model = Highlight::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'sequence' => 1,
            'url' => fake()->url(),
            'title' => ['en' => fake()->sentence(3)],
            'url_text' => ['en' => 'Read more'],
        ];
    }
}
