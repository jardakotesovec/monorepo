<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Publication;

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
