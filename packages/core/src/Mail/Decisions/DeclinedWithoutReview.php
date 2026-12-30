<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_INITIAL_DECLINE',
    name: 'mailable.decision.initialDecline.notifyAuthor.name',
    description: 'mailable.decision.initialDecline.notifyAuthor.description',
    groups: [MailGroup::Submission],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class DeclinedWithoutReview extends DecisionMail {}
