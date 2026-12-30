<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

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
