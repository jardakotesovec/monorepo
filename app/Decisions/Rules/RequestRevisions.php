<?php

namespace App\Decisions\Rules;

use App\Decisions\ConcludesReviews;
use App\Decisions\DecisionRules;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\RevisionsRequested;
use App\Models\ReviewRound;
use App\Models\Submission;

/** Revisions that the editors judge themselves. */
final class RequestRevisions extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [WorkflowStage::Review];
    }

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::RevisionsRequested;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return RevisionsRequested::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.requestRevisions';
    }
}
