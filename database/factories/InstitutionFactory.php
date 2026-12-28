<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Institution> */
final class InstitutionFactory extends Factory
{
    protected $model = Institution::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'name' => ['en' => fake()->company()],
        ];
    }
}
