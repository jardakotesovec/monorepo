<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** @extends Factory<Decision> */
final class DecisionFactory extends Factory
{
    protected $model = Decision::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'editor_id' => User::factory(),
            'stage_id' => WorkflowStage::first(),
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
