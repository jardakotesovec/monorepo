<?php

namespace Pkp\Core\Review;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** When the authors can answer the reviews of a round. Needs `reviewAssignments`, `authorResponse` and `submission.context` of it. */
final readonly class AuthorResponseRules
{
    /** The reviews are in: all of them, or as many as the context wants. */
    public static function isReady(ReviewRound $round): bool
    {
        $active = $round->reviewAssignments->reject(fn (ReviewAssignment $review) => $review->declined || $review->cancelled);
        $confirmed = self::confirmedReviews($round);
        $enough = $round->submission->context->num_reviews_per_submission;

        return ($confirmed > 0 && $confirmed === $active->count()) || ($enough > 0 && $confirmed >= $enough);
    }

    public static function confirmedReviews(ReviewRound $round): int
    {
        return $round->reviewAssignments->filter(fn (ReviewAssignment $review) => $review->status()->isReviewSubmitted() && $review->isConfirmedByEditor())->count();
    }

    /**
     * The reviews that keep an answer from the readers: the authors answer all of them at once.
     *
     * @param  Builder<ReviewAssignment>  $reviews
     */
    public static function onlyPrivate(Builder $reviews): void
    {
        $reviews->active()->where('is_review_publicly_visible', 0);
    }

    /** Readers can see reviews of the round, and all of those that the authors answer. */
    public static function isPublicWhenConfirmed(ReviewRound $round): bool
    {
        return CitableReviews::query()->where('review_round_id', $round->id)->exists()
            && $round->reviewAssignments()->where(self::onlyPrivate(...))->doesntExist();
    }

    public static function canRequest(ReviewRound $round): bool
    {
        return self::isReady($round) && ! $round->is_author_response_requested && $round->authorResponse === null;
    }

    /** After a request, and whenever the authors know the outcome of the round and may still explain themselves. */
    public static function canRespond(ReviewRound $round, ReviewRoundStatus $status): bool
    {
        return $round->authorResponse === null
            && ($round->is_author_response_requested || $status->awaitsRevisions() || $status === ReviewRoundStatus::Accepted);
    }
}
