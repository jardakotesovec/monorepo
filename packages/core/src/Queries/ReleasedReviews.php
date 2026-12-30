<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;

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
