<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\SentToReview;
use Pkp\Core\Models\Submission;

final class SendToReview extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return $this->review;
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
        return $this->review->filesForReview();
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
