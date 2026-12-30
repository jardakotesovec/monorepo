<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;

/** To work on a published submission again, e.g. on its next version. */
final class ReturnToWorkflow extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Done];
    }

    /** Where it was before it was done. */
    public function nextStage(Submission $submission): WorkflowStage
    {
        $done = $submission->decisions()
            ->whereIn('decision', [DecisionType::MoveToDone, DecisionType::ReturnToDone])
            ->newestFirst()
            ->first();

        return $done?->stage_id === null || $done->stage_id === WorkflowStage::Done ? WorkflowStage::Production : $done->stage_id;
    }

    public function nextStatus(): SubmissionStatus
    {
        return SubmissionStatus::Queued;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.returnToWorkflow';
    }
}
