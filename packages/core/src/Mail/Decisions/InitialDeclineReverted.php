<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_REVERT_INITIAL_DECLINE',
    name: 'mailable.decision.revertInitialDecline.notifyAuthor.name',
    description: 'mailable.decision.revertInitialDecline.notifyAuthor.description',
    groups: [MailGroup::Submission],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class InitialDeclineReverted extends DecisionMail {}
