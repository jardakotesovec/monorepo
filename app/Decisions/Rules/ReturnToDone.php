<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\DecisionType;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Models\ReviewRound;
use App\Models\Submission;

/** The work on a published submission is finished again. */
final class ReturnToDone extends DecisionRules
{
    public function stages(): array
    {
        return WorkflowStage::configurable();
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        $wasDone = $submission->decisions()->whereIn('decision', [DecisionType::MoveToDone, DecisionType::ReturnToDone])->exists()
            && $submission->publications()->where('status', PublicationStatus::Published)->exists();

        return $wasDone ? null : new StateConflict('never_done', __('editor.submission.workflowDecision.neverDone'));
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
        return 'editor.submission.decision.returnToDone';
    }
}
