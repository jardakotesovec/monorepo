<?php

namespace Database\Factories;

use App\Models\Affiliation;
use App\Models\Contributor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Affiliation> */
final class AffiliationFactory extends Factory
{
    protected $model = Affiliation::class;

    public function definition(): array
    {
        return [
            'author_id' => Contributor::factory(),
            'name' => ['en' => fake()->company()],
        ];
    }
}
