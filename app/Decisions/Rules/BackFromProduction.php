<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\BackFromProduction as BackFromProductionMail;
use App\Models\Submission;

final class BackFromProduction extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Production];
    }

    public function nextStage(Submission $submission): WorkflowStage
    {
        return WorkflowStage::Copyediting;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return BackFromProductionMail::class;
    }

    protected function key(): string
    {
        return 'editor.submission.decision.backToCopyediting';
    }
}
