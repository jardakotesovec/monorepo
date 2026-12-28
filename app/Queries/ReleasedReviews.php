<?php

namespace App\Queries;

use App\Models\ReviewAssignment;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Collection;

/** The reviews that the authors of a submission can read: open ones that an editor has confirmed. */
final readonly class ReleasedReviews
{
    /** @return Collection<int, ReviewAssignment> for ReleasedReviewResource */
    public static function of(Submission $submission): Collection
    {
        return $submission->reviewAssignments()
            ->released()
            ->with(['reviewer', 'recommendation', 'comments', 'formResponses', 'reviewForm.elements'])
            ->orderBy('round')
            ->orderBy('review_id')
            ->get();
    }
}
