<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

/** From copyediting to the beginning, for a submission that was accepted without a review. */
#[MailType(
    key: 'EDITOR_DECISION_BACK_TO_SUBMISSION',
    name: 'mailable.decision.backToSubmission.notifyAuthor.name',
    description: 'mailable.decision.backToSubmission.notifyAuthor.description',
    groups: [MailGroup::Copyediting],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class BackToSubmission extends DecisionMail {}
