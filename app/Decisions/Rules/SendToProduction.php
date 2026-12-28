<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\FileStage;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\SentToProduction;
use App\Models\Submission;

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
