<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_ASSIGN',
    name: 'mailable.editorAssigned.name',
    description: 'mailable.editorAssigned.description',
    groups: [MailGroup::Submission],
    to: [Role::Manager, Role::SectionEditor],
    log: EmailLogEvent::EditorAssigned,
)]
final class EditorAssigned extends SubmissionMail {}
