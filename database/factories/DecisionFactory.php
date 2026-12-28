<?php

namespace Database\Factories;

use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Models\Decision;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Decision> */
final class DecisionFactory extends Factory
{
    protected $model = Decision::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'editor_id' => User::factory(),
            'stage_id' => WorkflowStage::Submission,
            'decision' => DecisionType::SendToReview,
        ];
    }

    /** Taken in a review round. */
    public function inReview(ReviewRound $round, DecisionType $type = DecisionType::Accept): self
    {
        return $this->state([
            'submission_id' => $round->submission_id,
            'review_round_id' => $round->id,
            'round' => $round->round,
            'stage_id' => $round->stage_id,
            'decision' => $type,
        ]);
    }
}
