<?php

namespace App\Actions\Review;

use App\Access\AccessResolver;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Review\ReviewAction;
use Closure;
use Illuminate\Support\Facades\DB;

/** The frame of all changes to a review: one at a time, only in a state that allows it, and the round follows. */
final readonly class ChangeReview
{
    public function __construct(private UpdateReviewRoundStatus $updateRound, private AccessResolver $access) {}

    /** @param Closure(): mixed $change */
    public function handle(ReviewAssignment $review, ReviewAction $action, Closure $change): void
    {
        DB::transaction(function () use ($review, $action, $change) {
            // An editor can decide at the same time. In the order of RecordDecision.
            Submission::lockRow($review->submission_id);
            // Somebody else may have changed it since it was loaded.
            ReviewAssignment::lockRow($review->id);
            $review->refresh();
            $action->assertPossible($review);

            $review->last_modified = now();
            $change();

            $this->access->forget();
            $this->updateRound->handle($review->reviewRound);
        });
    }
}
