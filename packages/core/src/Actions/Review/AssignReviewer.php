<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewerAssigned;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Reviews\ReviewRequest;
use Pkp\Core\Mail\Reviews\ReviewRequestForNewRound;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\Notice;
use Pkp\Core\Review\ReviewDefaults;

/** Asks somebody to review a submission in its current round. */
final readonly class AssignReviewer
{
    use LocksSubmission;

    public function __construct(
        private UpdateReviewRoundStatus $updateRound,
        private AccessResolver $access,
        private ActivityLog $log,
        private Notifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  of the review assignment, in place of the defaults of the context
     * @param  list<int>|null  $fileIds  files for review that the reviewer gets, all of the round if null
     * @param  Notice|null  $notice  null if the reviewer gets no email
     */
    public function handle(ReviewRound $round, User $reviewer, array $attributes, ?array $fileIds, ?User $actor, ?Notice $notice): ReviewAssignment
    {
        return DB::transaction(function () use ($round, $reviewer, $attributes, $fileIds, $actor, $notice) {
            // Two editors at the same time must not ask the same person, nor ask while the other one ends the round.
            $this->lock($round->submission);
            $this->check($round, $reviewer);

            $review = $round->reviewAssignments()->create([
                ...ReviewDefaults::for($round->submission),
                ...$attributes,
                'submission_id' => $round->submission_id,
                'reviewer_id' => $reviewer->id,
                'stage_id' => $round->stage_id,
                'round' => $round->round,
                'date_assigned' => now(),
                'date_notified' => now(),
                'last_modified' => now(),
            ])->refresh()->setRelations(['submission' => $round->submission, 'reviewRound' => $round, 'reviewer' => $reviewer]);
            $review->files()->attach($fileIds ?? $round->files()->inStage($round->stage_id->filesForReview())->pluck('submission_files.submission_file_id'));

            $this->approveSuggestions($review, $actor);
            $this->access->forget();
            $this->updateRound->handle($round);

            $this->log->recordReview($review, SubmissionLogEvent::ReviewerAssigned, $actor);
            $this->notifier->send(NotificationType::ReviewAssignment, $round->submission->context, [$reviewer], $review);
            $notice?->send($round->round === 1 ? new ReviewRequest($review) : new ReviewRequestForNewRound($review), $reviewer);

            ReviewerAssigned::dispatch($review, $actor);

            return $review;
        });
    }

    private function check(ReviewRound $round, User $reviewer): void
    {
        if (! $round->submission->isInReview() || $round->submission->currentReviewRound()->value('review_round_id') !== $round->id) {
            throw new StateConflict('round_is_over', __('submission.review.roundIsOver'));
        }

        if ($round->reviewAssignments()->where('reviewer_id', $reviewer->id)->exists()) {
            throw new StateConflict('already_assigned', __('reviewer.list.currentlyAssigned'));
        }

        if ($reviewer->disabled || ! $reviewer->accessIn($round->submission->context)->hasRole(Role::Reviewer)) {
            throw new StateConflict('not_a_reviewer', __('api.reviews.assignments.invalidReviewer'));
        }

        if ($reviewer->accessTo($round->submission)->isAuthor()) {
            throw new StateConflict('is_author', __('submission.review.reviewerIsAuthor'));
        }
    }

    /** Whoever the authors proposed with this address is found now. */
    private function approveSuggestions(ReviewAssignment $review, ?User $actor): void
    {
        $review->submission->reviewerSuggestions()->pending()->get()
            ->filter(fn (ReviewerSuggestion $suggestion) => Str::lower($suggestion->email) === Str::lower($review->reviewer->email))
            ->each(fn (ReviewerSuggestion $suggestion) => $suggestion->update([
                'approved_at' => now(),
                'approver_id' => $actor?->id,
                'reviewer_id' => $review->reviewer_id,
            ]));
    }
}
