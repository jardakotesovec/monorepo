<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\ConcludesReviews;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Mail\Decisions\ResubmissionRequested;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** Revisions that go through another review round. */
final class RequestResubmission extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [$this->review];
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
