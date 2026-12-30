<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\ConcludesReviews;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\Accepted;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

final class Accept extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [$this->review];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Copyediting;
    }

    public function roundStatus(ReviewRound $round): ReviewRoundStatus
    {
        return ReviewRoundStatus::Accepted;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return Accepted::class;
    }

    public function filesFrom(): array
    {
        return [$this->review->revisions()->value => true];
    }

    public function filesTo(): FileStage
    {
        return FileStage::CopyeditingDraft;
    }

    public function asksForFee(): bool
    {
        return true;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.accept';
    }

    public function completedDescription(string $title): string
    {
        return __("{$this->key()}.completedDescription", ['title' => $title]);
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.copyediting');
    }
}
