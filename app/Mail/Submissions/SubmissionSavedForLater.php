<?php

namespace App\Mail\Submissions;

use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'SUBMISSION_SAVED_FOR_LATER',
    name: 'mailable.submissionSavedForLater.name',
    description: 'mailable.submissionSavedForLater.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    alternates: true,
)]
final class SubmissionSavedForLater extends SubmissionMail {}
