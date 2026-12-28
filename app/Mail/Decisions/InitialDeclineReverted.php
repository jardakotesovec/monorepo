<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
