<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
