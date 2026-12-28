<?php

namespace Database\Factories;

use App\Enums\DataRelationship;
use App\Models\DataCitation;
use App\Models\Publication;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DataCitation> */
final class DataCitationFactory extends Factory
{
    protected $model = DataCitation::class;

    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'title' => fake()->sentence(),
            'relationship_type' => DataRelationship::Supporting,
        ];
    }
}
