<?php

namespace Pkp\Core\Decisions;

use Illuminate\Support\Collection;
use Pkp\Core\Mail\Decisions\ReviewersInformed;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;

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
