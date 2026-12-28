<?php

namespace Database\Factories;

use App\Models\Citation;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Citation> */
final class CitationFactory extends Factory
{
    protected $model = Citation::class;

    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'raw_citation' => fake()->name().' ('.fake()->year().'). '.fake()->sentence(),
        ];
    }
}
