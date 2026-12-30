<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Pkp\Core\Enums\ReviewAssignmentStatus;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Review\ReviewAction;

/**
 * A review in the list of its reviewer. Get it from OwnReviews.
 *
 * It never says anything about the authors, other reviewers or the editors' view of the review.
 *
 * @mixin ReviewAssignment
 */
final class OwnReviewSummaryResource extends Resource
{
    public function toArray(Request $request): array
    {
        return self::describe($this->resource);
    }

    /** What OwnReviewResource says too. */
    public static function describe(ReviewAssignment $review): array
    {
        return [
            'id' => $review->id,
            'submissionId' => $review->submission_id,
            'stage' => self::enum($review->stage_id),
            'round' => $review->round,
            // As it was when the round began. Later versions are not what was reviewed.
            'title' => ($review->reviewRound->publication ?? $review->submission->currentPublication)?->fullTitle(),
            'reviewMethod' => self::enum($review->review_method),
            'status' => match (true) {
                $review->declined => 'declined',
                $review->date_completed !== null => 'submitted',
                ! $review->submission->isInReview() => 'closed',
                $review->date_confirmed !== null => 'accepted',
                default => 'awaitingResponse',
            },
            'isOverdue' => $review->submission->isInReview()
                && in_array($review->status(), [ReviewAssignmentStatus::ResponseOverdue, ReviewAssignmentStatus::ReviewOverdue], true),
            'assignedAt' => $review->date_notified?->toIso8601String(),
            'responseDueDate' => $review->date_response_due?->toDateString(),
            'dueDate' => $review->date_due?->toDateString(),
            'answeredAt' => $review->date_confirmed?->toIso8601String(),
            'submittedAt' => $review->date_completed?->toIso8601String(),
            'can' => [
                'respond' => ReviewAction::Answer->isPossible($review),
                'write' => ReviewAction::Write->isPossible($review),
            ],
        ];
    }
}
