<?php

namespace Pkp\Core\Decisions\Rules;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Decisions\ReviewRoundCancelled;
use Pkp\Core\Mail\Reviews\ReviewCancelled;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** The submission returns to the round before, or to where it came from. The reviewers are not needed any more. */
final class CancelReviewRound extends DecisionRules
{
    public function stages(): array
    {
        return [$this->review];
    }

    /** Once a reviewer has answered, there is something that must not get lost. */
    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        $isAnswered = $round?->reviewAssignments()
            ->where('cancelled', 0)
            ->where(fn (Builder $query) => $query->whereNotNull('date_confirmed')->orWhereNotNull('date_completed'))
            ->exists() ?? true;

        return match (true) {
            $isAnswered => new StateConflict('review_in_progress', __('editor.submission.decision.cancelReviewRound.restriction')),
            $round->files()->inStage($this->review->revisions())->exists() => new StateConflict('round_has_revisions', __('editor.submission.workflowDecision.roundHasRevisions')),
            default => null,
        };
    }

    /** Where the round before it is, which can be an internal review. */
    public function nextStage(Submission $submission): WorkflowStage
    {
        return $submission->reviewRounds()->newestFirst()->skip(1)->first()->stage_id ?? WorkflowStage::first();
    }

    public function discardsRound(): bool
    {
        return true;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return ReviewRoundCancelled::class;
    }

    public function reviewsToAnswer(ReviewRound $round): Collection
    {
        return $round->reviewAssignments()->active()->with('reviewer')->orderBy('review_id')->get();
    }

    public function mailToReviewer(Decision $decision, ReviewAssignment $review): ReviewCancelled
    {
        return new ReviewCancelled($review);
    }

    protected function key(): string
    {
        return 'editor.submission.decision.cancelReviewRound';
    }

    public function reviewersHint(): string
    {
        return __('editor.submission.decision.reviewerUnassigned.notifyReviewers.description');
    }
}
