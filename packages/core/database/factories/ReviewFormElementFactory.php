<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;

/** @extends Factory<ReviewFormElement> */
final class ReviewFormElementFactory extends Factory
{
    protected $model = ReviewFormElement::class;

    public function definition(): array
    {
        return [
            'review_form_id' => ReviewForm::factory(),
            'seq' => 1,
            'element_type' => ReviewFormElementType::Textarea,
            'required' => false,
            'included' => true,
            'question' => ['en' => fake()->sentence()],
        ];
    }

    public function choice(ReviewFormElementType $type, string ...$options): self
    {
        return $this->state(['element_type' => $type, 'possible_responses' => ['en' => $options]]);
    }
}
