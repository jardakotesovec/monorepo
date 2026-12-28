<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\Tombstone;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tombstone> */
final class TombstoneFactory extends Factory
{
    protected $model = Tombstone::class;

    public function definition(): array
    {
        return [
            'data_object_id' => Submission::factory(),
            'date_deleted' => now(),
            'set_spec' => 'journal:ART',
            'set_name' => 'Articles',
            'oai_identifier' => fn (array $attributes) => "oai:ojs.example.org:article/{$attributes['data_object_id']}",
        ];
    }
}
