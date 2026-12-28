<?php

namespace App\Mail\News;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variables\IssueVariables;
use App\Mail\Variables\JournalVariables;
use App\Models\Issue;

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

    protected const array SOURCES = [JournalVariables::class, IssueVariables::class];

    public function __construct(Issue $issue)
    {
        parent::__construct($issue->loadMissing('journal')->journal, new IssueVariables($issue));
    }
}
