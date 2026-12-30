<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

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
