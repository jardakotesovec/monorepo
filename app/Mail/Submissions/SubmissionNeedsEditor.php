<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
