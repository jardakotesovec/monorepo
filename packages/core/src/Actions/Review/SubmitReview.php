<?php

namespace Pkp\Core\Actions\Review;

use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewSubmitted;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\ReviewAction;
use Pkp\Core\Review\ReviewContent;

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
