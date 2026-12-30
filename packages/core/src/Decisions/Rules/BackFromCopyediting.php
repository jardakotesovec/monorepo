<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\BackFromCopyediting as BackFromCopyeditingMail;
use Pkp\Core\Mail\Decisions\BackToSubmission;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** Back to review, or to the beginning if the review was skipped. */
final class BackFromCopyediting extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Copyediting];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return $submission->currentReviewRound()->first()->stage_id ?? WorkflowStage::first();
    }

    /** The last one, which is the present one again. */
    public function roundToConclude(Submission $submission, ?ReviewRound $present): ?ReviewRound
    {
        return $submission->currentReviewRound()->first();
    }

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::ReturnedToReview;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return $this->isForReview($submission) ? BackFromCopyeditingMail::class : BackToSubmission::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.backFromCopyediting';
    }

    public function label(Submission $submission): string
    {
        return $this->isForReview($submission)
            ? parent::label($submission)
            : __('editor.submission.decision.backFromCopyediting.toSubmission');
    }

    private function isForReview(Submission $submission): bool
    {
        return $submission->reviewRounds()->exists();
    }
}
