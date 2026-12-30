<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Publication;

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
