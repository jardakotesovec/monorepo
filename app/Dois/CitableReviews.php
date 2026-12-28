<?php

namespace App\Dois;

use App\Models\ReviewAssignment;
use Illuminate\Database\Eloquent\Builder;

/** Reviews that can have a DOI: complete, confirmed by an editor, shown to the public and not cancelled. */
final class CitableReviews
{
    /** @return Builder<ReviewAssignment> */
    public static function query(): Builder
    {
        return ReviewAssignment::query()->active()->confirmedByEditor()
            ->whereNotNull('date_completed')
            ->where('is_review_publicly_visible', 1);
    }

    /** Must say the same as query(). */
    public static function includes(ReviewAssignment $review): bool
    {
        return ! $review->declined
            && ! $review->cancelled
            && $review->isConfirmedByEditor()
            && $review->date_completed !== null
            && $review->is_review_publicly_visible;
    }
}
