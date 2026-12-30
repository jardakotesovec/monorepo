<?php

namespace App\Mail;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Decisions\DecisionMail;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_SEND_TO_INTERNAL',
    name: 'mailable.decision.sendInternalReview.notifyAuthor.name',
    description: 'mailable.decision.sendInternalReview.notifyAuthor.description',
    groups: [MailGroup::Submission],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class SentToInternalReview extends DecisionMail {}
