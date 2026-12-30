<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Submission;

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
