<?php

namespace App\Decisions\Rules;

use App\Decisions\ConcludesReviews;
use App\Decisions\DecisionRules;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\ResubmissionRequested;
use App\Models\ReviewRound;
use App\Models\Submission;

/** Revisions that go through another review round. */
final class RequestResubmission extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [WorkflowStage::Review];
    }

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::ResubmissionRequested;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return ResubmissionRequested::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.resubmit';
    }
}
