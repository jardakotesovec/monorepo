<?php

namespace App\Decisions;

use App\Mail\SentToInternalReview;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;

final class SendToInternalReview extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::InternalReview;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return SentToInternalReview::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::Submission->value => true];
    }

    public function filesTo(): FileStage
    {
        return FileStage::InternalReviewFile;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.sendInternalReview';
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.internalReview');
    }
}
