<?php

namespace App\Mail\News;

use App\Mail\Variables\IssueVariables;
use App\Models\Issue;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variables\ContextVariables;

#[MailType(
    key: 'ISSUE_PUBLISH_NOTIFY',
    name: 'mailable.issuePublishNotify.name',
    description: 'mailable.issuePublishNotify.description',
    from: [Role::SectionEditor],
    to: [Role::Reader],
)]
final class IssuePublished extends TemplateMail
{
    use Unsubscribable;

    protected const array SOURCES = [ContextVariables::class, IssueVariables::class];

    public function __construct(Issue $issue)
    {
        parent::__construct($issue->loadMissing('context')->context, new IssueVariables($issue));
    }
}
