<?php

namespace App\Decisions;

use App\Mail\Decisions\ReviewersInformed;
use App\Models\Decision;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use Illuminate\Support\Collection;

/** The decision follows from the reviews of the round. Their reviewers can be thanked and told. */
trait ConcludesReviews
{
    /** @return Collection<int, ReviewAssignment> */
    public function reviewsToAnswer(ReviewRound $round): Collection
    {
        return $round->reviewAssignments()->active()->whereNotNull('date_completed')->with('reviewer')->orderBy('review_id')->get();
    }

    public function mailToReviewer(Decision $decision, ReviewAssignment $review): ReviewersInformed
    {
        return new ReviewersInformed($decision);
    }
}
