<?php

namespace App\Decisions\Rules;

use App\Decisions\ConcludesReviews;
use App\Decisions\DecisionRules;
use App\Enums\FileStage;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\Accepted;
use App\Models\ReviewRound;
use App\Models\Submission;

final class Accept extends DecisionRules
{
    use ConcludesReviews;

    public function stages(): array
    {
        return [WorkflowStage::Review];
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
        return [FileStage::ReviewRevision->value => true];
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
