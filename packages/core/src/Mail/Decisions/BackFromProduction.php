<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_BACK_FROM_PRODUCTION',
    name: 'mailable.decision.backToCopyediting.notifyAuthor.name',
    description: 'mailable.decision.backToCopyediting.notifyAuthor.description',
    groups: [MailGroup::Production],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class BackFromProduction extends DecisionMail {}
