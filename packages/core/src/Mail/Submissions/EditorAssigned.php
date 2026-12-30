<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_ASSIGN',
    name: 'mailable.editorAssigned.name',
    description: 'mailable.editorAssigned.description',
    groups: [MailGroup::Submission],
    to: [Role::Manager, Role::SectionEditor],
    log: EmailLogEvent::EditorAssigned,
)]
final class EditorAssigned extends SubmissionMail {}
