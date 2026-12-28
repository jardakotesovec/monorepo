<?php

namespace Database\Factories;

use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Publication> */
final class PublicationFactory extends Factory
{
    protected $model = Publication::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'title' => ['en' => fake()->sentence()],
            'abstract' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
