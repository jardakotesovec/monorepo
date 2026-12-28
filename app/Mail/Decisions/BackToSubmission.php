<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
