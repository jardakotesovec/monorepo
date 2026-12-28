<?php

namespace Database\Factories;

use App\Models\ReviewRound;
use App\Models\ReviewRoundAuthorResponse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewRoundAuthorResponse> */
final class ReviewRoundAuthorResponseFactory extends Factory
{
    protected $model = ReviewRoundAuthorResponse::class;

    public function definition(): array
    {
        return [
            'review_round_id' => ReviewRound::factory(),
            'user_id' => User::factory(),
            'text' => ['en' => '<p>'.fake()->sentence().'</p>'],
        ];
    }
}
