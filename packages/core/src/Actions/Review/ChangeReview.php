<?php

namespace Pkp\Core\Actions\Review;

use Closure;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\ReviewAction;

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
