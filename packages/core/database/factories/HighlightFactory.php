<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;

/** @extends Factory<Highlight> */
final class HighlightFactory extends Factory
{
    protected $model = Highlight::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'sequence' => 1,
            'url' => fake()->url(),
            'title' => ['en' => fake()->sentence(3)],
            'url_text' => ['en' => 'Read more'],
        ];
    }
}
