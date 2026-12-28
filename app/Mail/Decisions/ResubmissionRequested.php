<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_RESUBMIT',
    name: 'mailable.decision.resubmit.notifyAuthor.name',
    description: 'mailable.decision.resubmit.notifyAuthor.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class ResubmissionRequested extends DecisionMail
{
    use ReviewerComments;
}
