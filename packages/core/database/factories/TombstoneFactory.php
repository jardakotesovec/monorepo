<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\Tombstone;

/** @extends Factory<Tombstone> */
final class TombstoneFactory extends Factory
{
    protected $model = Tombstone::class;

    public function definition(): array
    {
        return [
            'data_object_id' => Submission::factory(),
            'date_deleted' => now(),
            'set_spec' => 'moss:ART',
            'set_name' => 'Mosses',
            'oai_identifier' => fn (array $attributes) => "oai:example.org:work/{$attributes['data_object_id']}",
        ];
    }
}
