<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Mail\Decisions\DeclinedWithoutReview;
use App\Models\ReviewRound;
use App\Models\Submission;

/** Declined without a review. */
final class InitialDecline extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return $submission->status === SubmissionStatus::Queued
            ? null
            : new StateConflict('wrong_status', __('editor.submission.workflowDecision.published'));
    }

    public function nextStatus(): SubmissionStatus
    {
        return SubmissionStatus::Declined;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return DeclinedWithoutReview::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.decline';
    }

    public function description(): string
    {
        return __('editor.submission.decision.initialDecline.description');
    }
}
