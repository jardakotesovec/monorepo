<?php

namespace Database\Factories;

use App\Enums\ContributorType;
use App\Models\Contributor;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Contributor> */
final class ContributorFactory extends Factory
{
    protected $model = Contributor::class;

    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'contributor_type' => ContributorType::Person,
            'given_name' => ['en' => fake()->firstName()],
            'family_name' => ['en' => fake()->lastName()],
            'email' => fake()->safeEmail(),
            'country' => 'CZ',
        ];
    }

    public function organization(): self
    {
        return $this->state([
            'contributor_type' => ContributorType::Organization,
            'given_name' => null,
            'family_name' => null,
            'organization_name' => ['en' => fake()->company()],
        ]);
    }

    public function anonymous(): self
    {
        return $this->state([
            'contributor_type' => ContributorType::Anonymous,
            'given_name' => null,
            'family_name' => null,
        ]);
    }
}
