<?php

namespace App\Decisions;

use Pkp\Core\Decisions\ConcludesReviews;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\SentToReview;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** The press itself is content with the book and asks others. */
final class SendToExternalReview extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [WorkflowStage::InternalReview];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Review;
    }

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::Accepted;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return SentToReview::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::InternalReviewRevision->value => true];
    }

    public function filesTo(): FileStage
    {
        return FileStage::ReviewFile;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.sendExternalReview';
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.externalReview');
    }
}
