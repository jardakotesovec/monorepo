<?php

namespace Database\Factories;

use App\Enums\ReviewMethod;
use App\Enums\WorkflowStage;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReviewAssignment> */
final class ReviewAssignmentFactory extends Factory
{
    protected $model = ReviewAssignment::class;

    public function definition(): array
    {
        return [
            'review_round_id' => ReviewRound::factory(),
            'submission_id' => fn (array $attributes) => ReviewRound::find($attributes['review_round_id'])->submission_id,
            'reviewer_id' => User::factory(),
            'stage_id' => WorkflowStage::Review,
            'review_method' => ReviewMethod::DoubleAnonymous,
            'date_assigned' => now(),
            'date_notified' => now(),
            'date_response_due' => now()->addWeeks(4),
            'date_due' => now()->addWeeks(8),
        ];
    }
}
