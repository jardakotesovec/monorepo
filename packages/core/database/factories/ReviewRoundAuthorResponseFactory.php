<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\User;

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
