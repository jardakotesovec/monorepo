<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\BackFromCopyediting as BackFromCopyeditingMail;
use App\Mail\Decisions\BackToSubmission;
use App\Models\ReviewRound;
use App\Models\Submission;

/** Back to review, or to the beginning if the review was skipped. */
final class BackFromCopyediting extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Copyediting];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return $this->isForReview($submission) ? WorkflowStage::Review : WorkflowStage::Submission;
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
