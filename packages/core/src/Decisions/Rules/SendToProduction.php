<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\SentToProduction;
use Pkp\Core\Models\Submission;

final class SendToProduction extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Copyediting];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Production;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return SentToProduction::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::Copyedited->value => true, FileStage::CopyeditingDraft->value => false];
    }

    public function filesTo(): FileStage
    {
        return FileStage::ProductionReady;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.sendToProduction';
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.production');
    }
}
