<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\InitialDeclineReverted;
use App\Models\Submission;

final class RevertInitialDecline extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Submission];
    }

    protected function revertsDecline(): bool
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
