<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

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
