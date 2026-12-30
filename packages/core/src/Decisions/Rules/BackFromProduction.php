<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Decisions\BackFromProduction as BackFromProductionMail;
use Pkp\Core\Models\Submission;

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
