<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Mail\Variable;

/** Leads the authors to the page where they answer the comments of the reviewers. */
trait AsksAuthorsToRespond
{
    abstract protected function reviewRoundId(): ?int;

    #[Variable('emailTemplate.variable.reviewRoundAuthorResponseUrl')]
    public function reviewRoundAuthorResponseUrl(): string
    {
        return $this->page('dashboard/mySubmissions', [
            'workflowSubmissionId' => $this->submission->id,
            'workflowMenuKey' => 'workflow_'.$this->submission->stage_id->value.'_'.$this->reviewRoundId(),
            'reviewResponseAction' => 'respond',
        ]);
    }
}
