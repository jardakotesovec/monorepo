<?php

namespace App\Mail\Submissions;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\PublicationVariables;
use App\Models\Publication;

#[MailType(
    key: 'AUTHOR_PUBLICATION_PUBLISHED',
    name: 'mailable.authorPublicationPublished.name',
    description: 'mailable.authorPublicationPublished.description',
    groups: [MailGroup::Production],
    to: [Role::Author],
)]
final class PublicationPublished extends TemplateMail
{
    use Unsubscribable;

    protected const array SOURCES = [JournalVariables::class, PublicationVariables::class];

    public function __construct(Publication $publication)
    {
        parent::__construct($publication->loadMissing('submission.journal')->submission->journal, new PublicationVariables($publication));
    }

    /** It comes from the journal, not from the person behind its address. */
    protected function senderName(): string
    {
        return (string) $this->journal()?->name;
    }
}
