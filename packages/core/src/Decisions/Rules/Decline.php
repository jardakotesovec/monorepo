<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\ConcludesReviews;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Decisions\Declined;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

final class Decline extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [$this->review];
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
