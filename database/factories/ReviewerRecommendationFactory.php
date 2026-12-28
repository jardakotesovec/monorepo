<?php

namespace Database\Factories;

use App\Enums\RecommendationType;
use App\Models\Journal;
use App\Models\ReviewerRecommendation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewerRecommendation> */
final class ReviewerRecommendationFactory extends Factory
{
    protected $model = ReviewerRecommendation::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'status' => true,
            'type' => RecommendationType::Approved,
            'title' => ['en' => fake()->words(2, true)],
        ];
    }
}
