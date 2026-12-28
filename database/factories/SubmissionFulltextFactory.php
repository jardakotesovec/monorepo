<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionFulltext;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionFulltext> */
final class SubmissionFulltextFactory extends Factory
{
    protected $model = SubmissionFulltext::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'publication_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->current_publication_id,
            'locale' => 'en',
            'title' => fake()->sentence(),
            'abstract' => fake()->paragraph(),
            'body' => fake()->paragraphs(3, true),
            'authors' => fake()->name(),
        ];
    }
}
