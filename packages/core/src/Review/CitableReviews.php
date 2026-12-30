<?php

namespace Pkp\Core\Review;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;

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

    /** @return HasMany<ReviewAssignment, Submission> `$submission->citableReviews`, if the application names it */
    public static function of(Submission $submission): HasMany
    {
        return $submission->hasMany(ReviewAssignment::class, 'submission_id')->mergeConstraintsFrom(self::query())->with('reviewRound')->orderBy('review_id');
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
