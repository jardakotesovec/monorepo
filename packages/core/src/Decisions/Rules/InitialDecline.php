<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Decisions\DeclinedWithoutReview;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** Declined without a review. */
final class InitialDecline extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::first()];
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
