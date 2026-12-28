<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\FileStage;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\SentToReview;
use App\Models\Submission;

final class SendToReview extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Review;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return SentToReview::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::Submission->value => true];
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
