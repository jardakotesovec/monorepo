<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_BACK_FROM_COPYEDITING',
    name: 'mailable.decision.backFromCopyediting.notifyAuthor.name',
    description: 'mailable.decision.backFromCopyediting.notifyAuthor.description',
    groups: [MailGroup::Copyediting],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class BackFromCopyediting extends DecisionMail {}
