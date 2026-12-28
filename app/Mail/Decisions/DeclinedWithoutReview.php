<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
