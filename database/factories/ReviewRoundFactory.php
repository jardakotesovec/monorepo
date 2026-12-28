<?php

namespace Database\Factories;

use App\Enums\WorkflowStage;
use App\Models\ReviewRound;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewRound> */
final class ReviewRoundFactory extends Factory
{
    protected $model = ReviewRound::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'stage_id' => WorkflowStage::Review,
            'round' => 1,
        ];
    }
}
