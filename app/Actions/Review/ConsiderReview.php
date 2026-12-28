<?php

namespace App\Actions\Review;

use App\Activity\ActivityLog;
use App\Enums\ReviewConsideration;
use App\Enums\SubmissionLogEvent;
use App\Events\ReviewAssignmentChanged;
use App\Exceptions\StateConflict;
use App\Mail\Reviews\ReviewAcknowledgement;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Review\Notice;
use App\Review\ReviewAction;

/** What an editor makes of a review that was handed in. */
final readonly class ConsiderReview
{
    public function __construct(private ChangeReview $change, private ActivityLog $log) {}

    public function markAsViewed(ReviewAssignment $review): void
    {
        if (! ReviewAction::MarkAsViewed->isPossible($review)) {
            // Opening a review again is no mistake.
            return;
        }

        $this->change->handle($review, ReviewAction::MarkAsViewed, fn () => $review->update(['considered' => ReviewConsideration::Viewed]));
    }

    public function confirm(ReviewAssignment $review, User $editor): void
    {
        $this->change->handle($review, ReviewAction::Confirm, function () use ($review, $editor) {
            if ($review->reviewer_recommendation_id === null && $review->submission->journal->reviewerRecommendations()->active()->exists()) {
                throw new StateConflict('recommendation_missing', __('editor.review.confirmReview.missingRecommendation'));
            }

            $review->update([
                'considered' => $review->considered === ReviewConsideration::Unconsidered ? ReviewConsideration::Reconsidered : ReviewConsideration::Considered,
                'date_considered' => now(),
            ]);
            $this->record($review, SubmissionLogEvent::ReviewConfirmed, $editor);
        });
    }

    public function revertConfirmation(ReviewAssignment $review, User $editor): void
    {
        $this->change->handle($review, ReviewAction::RevertConfirmation, function () use ($review, $editor) {
            $review->update(['considered' => ReviewConsideration::Unconsidered, 'date_considered' => null]);
            $this->record($review, SubmissionLogEvent::ReviewUnconsidered, $editor);
        });
    }

    public function thank(ReviewAssignment $review, ?Notice $notice, ?User $editor): void
    {
        $this->change->handle($review, ReviewAction::Thank, function () use ($review, $notice, $editor) {
            $review->update(['date_acknowledged' => now()]);
            $notice?->send(new ReviewAcknowledgement($review), $review->reviewer);

            ReviewAssignmentChanged::dispatch($review, $editor);
        });
    }

    /** @param int|null $quality 1 to 5, null for no rating */
    public function rate(ReviewAssignment $review, ?int $quality): void
    {
        $this->change->handle($review, ReviewAction::Rate, fn () => $review->update(['quality' => $quality, 'date_rated' => $quality === null ? null : now()]));
    }

    private function record(ReviewAssignment $review, SubmissionLogEvent $event, User $editor): void
    {
        $this->log->recordReview($review, $event, $editor, ['editor_id' => $editor->id, 'editor_name' => $editor->name()]);

        ReviewAssignmentChanged::dispatch($review, $editor);
    }
}
