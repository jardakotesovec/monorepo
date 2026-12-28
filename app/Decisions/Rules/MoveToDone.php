<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\Submission;

/** Follows by itself when a version of record is published, whatever the stage. */
final class MoveToDone extends DecisionRules
{
    public function stages(): array
    {
        return WorkflowStage::configurable();
    }

    public function isForEditors(): bool
    {
        return false;
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Done;
    }

    public function nextStatus(): SubmissionStatus
    {
        return SubmissionStatus::Published;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.moveToDone';
    }
}
