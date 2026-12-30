<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Mail\Decisions\DeclineReverted;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

final class RevertDecline extends DecisionRules
{
    public function stages(): array
    {
        return [$this->review];
    }

    public function revertsDecline(): bool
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
            ->whereNotIn('decision', app(Decisions::class)->like(DecisionType::Decline, DecisionType::RevertDecline))
            ->newestFirst()
            ->first();

        return match ($before?->decision->like()) {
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
