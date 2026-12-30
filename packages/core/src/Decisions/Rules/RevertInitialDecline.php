<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\InitialDeclineReverted;
use Pkp\Core\Models\Submission;

final class RevertInitialDecline extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::first()];
    }

    public function revertsDecline(): bool
    {
        return true;
    }

    public function nextStatus(): SubmissionStatus
    {
        return SubmissionStatus::Queued;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return InitialDeclineReverted::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.revertDecline';
    }

    public function completedDescription(string $title): string
    {
        return __('editor.submission.decision.revertInitialDecline.completed.description', ['title' => $title]);
    }
}
