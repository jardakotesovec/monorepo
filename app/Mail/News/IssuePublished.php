<?php

namespace App\Mail\News;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variables\IssueVariables;
use App\Mail\Variables\JournalVariables;
use App\Models\Issue;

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

    protected const array SOURCES = [JournalVariables::class, IssueVariables::class];

    public function __construct(Issue $issue)
    {
        parent::__construct($issue->loadMissing('journal')->journal, new IssueVariables($issue));
    }
}
