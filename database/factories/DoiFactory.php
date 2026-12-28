<?php

namespace Database\Factories;

use App\Models\Doi;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Doi> */
final class DoiFactory extends Factory
{
    protected $model = Doi::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'doi' => '10.1234/'.fake()->unique()->lexify('????????'),
        ];
    }
}
