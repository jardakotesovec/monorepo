<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewerRecommendation;

/** @extends Factory<ReviewerRecommendation> */
final class ReviewerRecommendationFactory extends Factory
{
    protected $model = ReviewerRecommendation::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'status' => true,
            'type' => RecommendationType::Approved,
            'title' => ['en' => fake()->words(2, true)],
        ];
    }
}
