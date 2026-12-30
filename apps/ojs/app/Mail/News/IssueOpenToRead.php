<?php

namespace App\Mail\News;

use App\Mail\Variables\IssueVariables;
use App\Models\Issue;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variables\ContextVariables;

/** An issue of a journal with delayed open access is free from now on. */
#[MailType(
    key: 'OPEN_ACCESS_NOTIFY',
    name: 'mailable.openAccessNotify.name',
    description: 'mailable.openAccessNotify.description',
    to: [Role::Reader],
)]
final class IssueOpenToRead extends TemplateMail
{
    use Unsubscribable;

    protected const array SOURCES = [ContextVariables::class, IssueVariables::class];

    public function __construct(Issue $issue)
    {
        parent::__construct($issue->loadMissing('context')->context, new IssueVariables($issue));
    }
}
