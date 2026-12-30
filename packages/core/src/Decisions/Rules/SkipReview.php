<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\ReviewSkipped;
use Pkp\Core\Models\Submission;

/** Accepted without a review. */
final class SkipReview extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Copyediting;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return ReviewSkipped::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::Submission->value => true];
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
        return 'editor.submission.decision.skipReview';
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.copyediting');
    }
}
