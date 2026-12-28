<?php

namespace Database\Factories;

use App\Models\Funder;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Funder> */
final class FunderFactory extends Factory
{
    protected $model = Funder::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'name' => ['en' => fake()->company()],
        ];
    }
}
