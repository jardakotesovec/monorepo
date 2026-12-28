<?php

namespace App\Actions\Review;

use App\Actions\Files\DeleteSubmissionFile;
use App\Actions\Tasks\LeaveTasks;
use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Events\ReviewerWithdrawn;
use App\Mail\Reviews\ReviewCancelled;
use App\Mail\Reviews\ReviewerUnassigned;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Notifications\Notifier;
use App\Review\Notice;
use App\Review\ReviewAction;

/** Ends the work of a reviewer. A request without an answer goes completely, a review that was agreed on stays as cancelled. */
final readonly class WithdrawReviewer
{
    public function __construct(
        private ChangeReview $change,
        private DeleteSubmissionFile $deleteFile,
        private LeaveTasks $leaveTasks,
        private ActivityLog $log,
        private Notifier $notifier,
    ) {}

    public function unassign(ReviewAssignment $review, ?User $actor, ?Notice $notice): void
    {
        $this->change->handle($review, ReviewAction::Unassign, function () use ($review, $actor, $notice) {
            $notice?->send(new ReviewerUnassigned($review), $review->reviewer);
            $this->withdraw($review, $actor);

            $review->attachments()->get()->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file, $actor));
            $review->comments()->get()->each(fn (ReviewComment $comment) => $comment->delete());
            $review->delete();

            ReviewerWithdrawn::dispatch($review, $actor);
        });
    }

    public function cancel(ReviewAssignment $review, ?User $actor, ?Notice $notice): void
    {
        $this->change->handle($review, ReviewAction::Cancel, function () use ($review, $actor, $notice) {
            $notice?->send(new ReviewCancelled($review), $review->reviewer);
            $this->withdraw($review, $actor);
            $review->update(['cancelled' => true, 'date_cancelled' => now()]);

            ReviewerWithdrawn::dispatch($review, $actor);
        });
    }

    private function withdraw(ReviewAssignment $review, ?User $actor): void
    {
        $this->notifier->clear($review);
        $this->leaveTasks($review, $actor);
        $this->log->recordReview($review, SubmissionLogEvent::ReviewCleared, $actor);
    }

    /** Whoever has nothing else to do with the submission does not take part in its discussions any more. */
    private function leaveTasks(ReviewAssignment $review, ?User $actor): void
    {
        $stays = $review->submission->reviewAssignments()->active()->where('reviewer_id', $review->reviewer_id)->whereKeyNot($review->id)->exists()
            || $review->submission->stageAssignments()->where('user_id', $review->reviewer_id)->exists();

        if (! $stays) {
            $this->leaveTasks->handle($review->submission, $review->reviewer, $actor);
        }
    }
}
