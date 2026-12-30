<?php

namespace Pkp\Core\Mail\Variables;

use Illuminate\Support\HtmlString;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Html;

final class SubmissionVariables extends Variables
{
    public function __construct(public readonly Submission $submission)
    {
        parent::__construct($submission->loadMissing('context')->context);
    }

    #[Variable('emailTemplate.variable.submission.submissionId')]
    public function submissionId(): string
    {
        return (string) $this->submission->id;
    }

    #[Variable('emailTemplate.variable.submission.submissionTitle')]
    public function submissionTitle(): HtmlString
    {
        return new HtmlString(Html::inline($this->submission->loadMissing('currentPublication')->currentPublication?->fullTitle()));
    }

    #[Variable('emailTemplate.variable.submission.submissionAbstract')]
    public function submissionAbstract(): HtmlString
    {
        return new HtmlString(Html::clean($this->submission->loadMissing('currentPublication')->currentPublication?->abstract->best()));
    }

    #[Variable('emailTemplate.variable.submission.authors')]
    public function authors(): string
    {
        $publication = $this->submission->loadMissing('currentPublication.contributors')->currentPublication;

        return $this->enumerate($publication ? $publication->contributors->map(fn (Contributor $contributor) => $contributor->name()) : []);
    }

    #[Variable('emailTemplate.variable.submission.authorsShort')]
    public function authorsShort(): string
    {
        return (string) $this->submission->loadMissing('currentPublication.contributors')->currentPublication?->authorsShort();
    }

    #[Variable('emailTemplate.variable.submission.submissionUrl')]
    public function submissionUrl(): string
    {
        return $this->page('dashboard/editorial', ['workflowSubmissionId' => $this->submission->id]);
    }

    #[Variable('emailTemplate.variable.submission.authorSubmissionUrl')]
    public function authorSubmissionUrl(): string
    {
        return $this->page('dashboard/mySubmissions', ['workflowSubmissionId' => $this->submission->id]);
    }

    #[Variable('emailTemplate.variable.submission.submissionWizardUrl')]
    public function submissionWizardUrl(): string
    {
        return $this->page('submission', ['id' => $this->submission->id]);
    }

    #[Variable('emailTemplate.variable.submission.submissionPublishedUrl')]
    public function submissionPublishedUrl(): string
    {
        $publication = $this->submission->loadMissing('currentPublication')->currentPublication;

        return $this->page(ApplicationDefinition::current()->workPath().'/'.($publication?->url_path ?: $this->submission->id));
    }
}
