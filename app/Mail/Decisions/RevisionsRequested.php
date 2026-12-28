<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_REVISIONS',
    name: 'mailable.decision.requestRevisions.notifyAuthor.name',
    description: 'mailable.decision.requestRevisions.notifyAuthor.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class RevisionsRequested extends DecisionMail
{
    use AsksAuthorsToRespond, ReviewerComments;
}
