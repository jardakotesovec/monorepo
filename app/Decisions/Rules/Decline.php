<?php

namespace App\Decisions\Rules;

use App\Decisions\ConcludesReviews;
use App\Decisions\DecisionRules;
use App\Enums\ReviewRoundStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Mail\Decisions\Declined;
use App\Models\ReviewRound;
use App\Models\Submission;

final class Decline extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [WorkflowStage::Review];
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

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::Declined;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return Declined::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.decline';
    }
}
