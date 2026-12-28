<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\FileStage;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Mail\Decisions\ReviewRoundCancelled;
use App\Mail\Reviews\ReviewCancelled;
use App\Models\Decision;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The submission returns to the round before, or to where it came from. The reviewers are not needed any more. */
final class CancelReviewRound extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Review];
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
            $round->files()->inStage(FileStage::ReviewRevision)->exists() => new StateConflict('round_has_revisions', __('editor.submission.workflowDecision.roundHasRevisions')),
            default => null,
        };
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return $submission->reviewRounds()->count() > 1 ? WorkflowStage::Review : WorkflowStage::Submission;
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
