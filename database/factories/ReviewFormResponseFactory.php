<?php

namespace Database\Factories;

use App\Models\ReviewAssignment;
use App\Models\ReviewFormElement;
use App\Models\ReviewFormResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewFormResponse> */
final class ReviewFormResponseFactory extends Factory
{
    protected $model = ReviewFormResponse::class;

    public function definition(): array
    {
        return [
            'review_id' => ReviewAssignment::factory(),
            'review_form_element_id' => ReviewFormElement::factory(),
            'response_value' => fake()->sentence(),
        ];
    }
}
