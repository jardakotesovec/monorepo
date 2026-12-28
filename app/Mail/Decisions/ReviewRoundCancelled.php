<?php

namespace App\Mail\Decisions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'EDITOR_DECISION_CANCEL_REVIEW_ROUND',
    name: 'mailable.decision.cancelReviewRound.notifyAuthor.name',
    description: 'mailable.decision.cancelReviewRound.notifyAuthor.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class ReviewRoundCancelled extends DecisionMail {}
