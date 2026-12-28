<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\ReviewForm;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewForm> */
final class ReviewFormFactory extends Factory
{
    protected $model = ReviewForm::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Journal)->getMorphClass(),
            'assoc_id' => Journal::factory(),
            'seq' => 1,
            'is_active' => true,
            'title' => ['en' => fake()->sentence(3)],
        ];
    }
}
