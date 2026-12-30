<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBMISSION_SAVED_FOR_LATER',
    name: 'mailable.submissionSavedForLater.name',
    description: 'mailable.submissionSavedForLater.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    alternates: true,
)]
final class SubmissionSavedForLater extends SubmissionMail {}
