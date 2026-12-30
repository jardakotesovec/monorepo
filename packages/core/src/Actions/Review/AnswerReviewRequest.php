<?php

namespace Pkp\Core\Actions\Review;

use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewRequestAnswered;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\CompetingInterests;
use Pkp\Core\Review\ReviewAction;

/** Accepts or declines a request to review: the reviewer does it, or an editor who heard from them in another way. */
final readonly class AnswerReviewRequest
{
    public function __construct(private ChangeReview $change, private ActivityLog $log, private Notifier $notifier) {}

    /**
     * @param  CompetingInterests|null  $interests  null if the reviewer was not asked
     * @param  array{subject: string, body: string}|null  $message  what the editors get to read in place of the template
     */
    public function handle(ReviewAssignment $review, bool $accepts, ?User $actor, ?CompetingInterests $interests = null, ?array $message = null): void
    {
        $this->change->handle($review, ReviewAction::Answer, function () use ($review, $accepts, $actor, $interests, $message) {
            $review->update([
                ...$interests?->attributes() ?? [],
                'declined' => ! $accepts,
                'date_confirmed' => now(),
                'step' => $accepts ? 2 : 1,
            ]);

            if (! $accepts) {
                $this->notifier->clear($review, NotificationType::ReviewAssignment);
            }

            $this->log->recordReview($review, $accepts ? SubmissionLogEvent::ReviewAccepted : SubmissionLogEvent::ReviewDeclined, $actor);

            ReviewRequestAnswered::dispatch($review, $actor, $message);
        });
    }
}
