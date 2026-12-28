<?php

namespace Database\Factories;

use App\Models\ReviewerSuggestion;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewerSuggestion> */
final class ReviewerSuggestionFactory extends Factory
{
    protected $model = ReviewerSuggestion::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'suggesting_user_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'given_name' => ['en' => fake()->firstName()],
            'family_name' => ['en' => fake()->lastName()],
            'affiliation' => ['en' => fake()->company()],
            'suggestion_reason' => ['en' => fake()->sentence()],
        ];
    }
}
