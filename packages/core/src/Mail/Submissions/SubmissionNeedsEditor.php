<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBMISSION_NEEDS_EDITOR',
    name: 'mailable.submissionNeedsEditor.name',
    description: 'mailable.submissionNeedsEditor.description',
    groups: [MailGroup::Submission],
    to: [Role::Manager],
    log: EmailLogEvent::NeedsEditor,
)]
final class SubmissionNeedsEditor extends SubmissionMail
{
    use Unsubscribable;
}
