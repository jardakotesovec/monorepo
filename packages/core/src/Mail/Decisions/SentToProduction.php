<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_SEND_TO_PRODUCTION',
    name: 'mailable.decision.sendToProduction.notifyAuthor.name',
    description: 'mailable.decision.sendToProduction.notifyAuthor.description',
    groups: [MailGroup::Copyediting],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class SentToProduction extends DecisionMail {}
