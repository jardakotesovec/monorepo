<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\PublicationVariables;
use Pkp\Core\Models\Publication;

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

    protected const array SOURCES = [ContextVariables::class, PublicationVariables::class];

    public function __construct(Publication $publication)
    {
        parent::__construct($publication->loadMissing('submission.context')->submission->context, new PublicationVariables($publication));
    }

    /** It comes from the context, not from the person behind its address. */
    protected function senderName(): string
    {
        return (string) $this->context()?->name;
    }
}
