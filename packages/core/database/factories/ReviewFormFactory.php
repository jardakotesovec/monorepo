<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewForm;

/** @extends Factory<ReviewForm> */
final class ReviewFormFactory extends Factory
{
    protected $model = ReviewForm::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Context)->getMorphClass(),
            'assoc_id' => Context::factory(),
            'seq' => 1,
            'is_active' => true,
            'title' => ['en' => fake()->sentence(3)],
        ];
    }
}
