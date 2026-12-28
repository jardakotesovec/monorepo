<?php

namespace App\Actions\Review;

use App\Activity\ActivityLog;
use App\Enums\NotificationType;
use App\Enums\ReviewConsideration;
use App\Enums\SubmissionLogEvent;
use App\Events\ReviewSubmitted;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Notifications\Notifier;
use App\Review\ReviewAction;
use App\Review\ReviewContent;

/** The reviewer hands the review in. That it is complete is checked by the request. */
final readonly class SubmitReview
{
    public function __construct(private ChangeReview $change, private ActivityLog $log, private Notifier $notifier) {}

    public function handle(ReviewAssignment $review, ReviewContent $content, User $reviewer): void
    {
        $this->change->handle($review, ReviewAction::Write, function () use ($review, $content, $reviewer) {
            $content->writeTo($review);
            $this->finish($review, $reviewer);
        });
    }

    /** Also for an editor who hands it in for the reviewer, within the change of the review. */
    public function finish(ReviewAssignment $review, User $actor): void
    {
        $review->update([
            'date_confirmed' => $review->date_confirmed ?? now(),
            'date_completed' => now(),
            'considered' => ReviewConsideration::New,
            'step' => 4,
        ]);

        $this->notifier->clear($review, [NotificationType::ReviewAssignment, NotificationType::ReviewAssignmentUpdated]);
        $this->log->recordReview($review, SubmissionLogEvent::ReviewReady, $actor);

        ReviewSubmitted::dispatch($review, $actor);
    }
}
