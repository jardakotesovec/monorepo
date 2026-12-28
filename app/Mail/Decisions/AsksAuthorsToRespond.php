<?php

namespace App\Mail\Decisions;

use App\Enums\WorkflowStage;
use App\Mail\Variable;

/** Leads the authors to the page where they answer the comments of the reviewers. */
trait AsksAuthorsToRespond
{
    abstract protected function reviewRoundId(): ?int;

    #[Variable('emailTemplate.variable.reviewRoundAuthorResponseUrl')]
    public function reviewRoundAuthorResponseUrl(): string
    {
        return $this->page('dashboard/mySubmissions', [
            'workflowSubmissionId' => $this->submission->id,
            'workflowMenuKey' => 'workflow_'.WorkflowStage::Review->value.'_'.$this->reviewRoundId(),
            'reviewResponseAction' => 'respond',
        ]);
    }
}
