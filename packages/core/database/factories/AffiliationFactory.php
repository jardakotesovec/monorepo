<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;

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
