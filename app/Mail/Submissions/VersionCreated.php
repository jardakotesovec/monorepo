<?php

namespace App\Mail\Submissions;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
