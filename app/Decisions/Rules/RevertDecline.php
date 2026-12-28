<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\DecisionType;
use App\Enums\ReviewRoundStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\DeclineReverted;
use App\Models\ReviewRound;
use App\Models\Submission;

final class RevertDecline extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Review];
    }

    protected function revertsDecline(): bool
    {
        return true;
    }

    public function nextStatus(): SubmissionStatus
    {
        return SubmissionStatus::Queued;
    }

    /** Revisions that were asked for before the submission was declined are still wanted. */
    public function roundStatus(ReviewRound $round): ?ReviewRoundStatus
    {
        $before = $round->decisions()
            ->recommendations(false)
            ->whereNotIn('decision', [DecisionType::Decline, DecisionType::RevertDecline])
            ->newestFirst()
            ->first();

        return match ($before?->decision) {
            DecisionType::RequestRevisions => ReviewRoundStatus::RevisionsRequested,
            DecisionType::RequestResubmission => ReviewRoundStatus::ResubmissionRequested,
            default => null,
        };
    }

    public function mailToAuthors(Submission $submission): string
    {
        return DeclineReverted::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.revertDecline';
    }
}
