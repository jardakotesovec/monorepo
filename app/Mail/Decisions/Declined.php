<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_DECLINE',
    name: 'mailable.decision.decline.notifyAuthor.name',
    description: 'mailable.decision.decline.notifyAuthor.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class Declined extends DecisionMail
{
    use ReviewerComments;
}
