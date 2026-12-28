<?php

namespace App\Actions\Review;

use App\Models\ReviewRound;
use App\Review\ReviewRoundProgress;

/** Stores where a round stands. Call it after everything that can change it. */
final readonly class UpdateReviewRoundStatus
{
    public function __construct(private ReviewRoundProgress $progress) {}

    public function handle(ReviewRound $round): void
    {
        // Those that are loaded can be from before the change.
        $round->unsetRelation('reviewAssignments');
        $round->update(['status' => $this->progress->of($round)]);
    }
}
