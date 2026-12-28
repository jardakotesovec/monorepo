<?php

namespace App\Actions\Review;

use App\Activity\ActivityLog;
use App\Enums\NotificationType;
use App\Enums\SubmissionLogEvent;
use App\Events\ReviewerAssigned;
use App\Mail\Reviews\ReviewReinstated;
use App\Mail\Reviews\ReviewRequestResent;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Notifications\Notifier;
use App\Review\Notice;
use App\Review\ReviewAction;
use Carbon\CarbonInterface;

/** Brings a reviewer back who declined or whose review was cancelled. */
final readonly class AskReviewerAgain
{
    public function __construct(private ChangeReview $change, private ActivityLog $log, private Notifier $notifier) {}

    /** After a refusal. The request is as new. */
    public function resend(ReviewAssignment $review, CarbonInterface $responseDue, CarbonInterface $reviewDue, ?User $actor, ?Notice $notice): void
    {
        $this->change->handle($review, ReviewAction::Resend, function () use ($review, $responseDue, $reviewDue, $actor, $notice) {
            $review->update([
                'declined' => false,
                'cancelled' => false,
                'request_resent' => true,
                'date_confirmed' => null,
                'date_notified' => now(),
                'date_reminded' => null,
                'date_response_due' => $responseDue,
                'date_due' => $reviewDue,
                'step' => 1,
            ]);

            $this->tell($review, $actor, SubmissionLogEvent::ReviewerAssigned, 'log.review.reviewerResendRequest');
            $notice?->send(new ReviewRequestResent($review), $review->reviewer);
        });
    }

    /** After it was cancelled. It goes on where it was. */
    public function reinstate(ReviewAssignment $review, ?User $actor, ?Notice $notice): void
    {
        $this->change->handle($review, ReviewAction::Reinstate, function () use ($review, $actor, $notice) {
            $review->update(['cancelled' => false, 'date_cancelled' => null]);

            $this->tell($review, $actor, SubmissionLogEvent::ReviewReinstated);
            $notice?->send(new ReviewReinstated($review), $review->reviewer);
        });
    }

    private function tell(ReviewAssignment $review, ?User $actor, SubmissionLogEvent $event, ?string $message = null): void
    {
        $this->log->recordReview($review, $event, $actor, message: $message);

        if ($review->date_completed === null) {
            $this->notifier->send(NotificationType::ReviewAssignment, $review->submission->journal, [$review->reviewer], $review);
        }

        ReviewerAssigned::dispatch($review, $actor);
    }
}
