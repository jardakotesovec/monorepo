<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'VERSION_CREATED',
    name: 'mailable.publicationVersionNotify.name',
    description: 'mailable.publicationVersionNotify.description',
    groups: [MailGroup::Production],
    to: [Role::SectionEditor],
)]
final class VersionCreated extends SubmissionMail
{
    use Unsubscribable;
}
