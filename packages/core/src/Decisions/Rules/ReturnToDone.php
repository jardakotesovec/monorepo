<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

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
