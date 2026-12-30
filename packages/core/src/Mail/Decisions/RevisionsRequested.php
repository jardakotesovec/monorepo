<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
