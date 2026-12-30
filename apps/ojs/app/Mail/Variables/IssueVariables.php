<?php

namespace App\Mail\Variables;

use App\Models\Issue;
use App\Queries\IssueContents;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\Variables;
use Pkp\Core\Models\Publication;

final class IssueVariables extends Variables
{
    public function __construct(private readonly Issue $issue)
    {
        parent::__construct($issue->loadMissing('context')->context);
    }

    #[Variable('emailTemplate.variable.issueId')]
    public function issueId(): string
    {
        return (string) $this->issue->id;
    }

    #[Variable('emailTemplate.variable.issue.issueIdentification')]
    public function issueIdentification(): string
    {
        return $this->issue->identification();
    }

    #[Variable('emailTemplate.variable.issue.issuePublishedUrl')]
    public function issueUrl(): string
    {
        return $this->page('issue/view/'.$this->issue->urlId());
    }

    #[Variable('emailTemplate.variable.issue.issueTableOfContents')]
    public function issueToc(): Htmlable
    {
        return new HtmlString(view('mail.issue-toc', [
            'doi' => $this->issue->doi?->url(),
            'identifiers' => app(PublicIdentifiers::class)->of($this->issue, $this->issue->context),
            'sections' => app(IssueContents::class)->of($this->issue, scheduled: false, with: ['contributors.roles']),
            'url' => fn (Publication $publication) => $this->page('article/view/'.($publication->url_path ?: $publication->submission_id)),
        ])->render());
    }
}
