<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
