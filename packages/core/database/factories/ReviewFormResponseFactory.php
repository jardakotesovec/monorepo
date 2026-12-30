<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewFormResponse;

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
