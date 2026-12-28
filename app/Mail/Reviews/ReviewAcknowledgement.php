<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_ACK',
    name: 'mailable.reviewAcknowledgement.name',
    description: 'mailable.reviewAcknowledgement.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    log: EmailLogEvent::ReviewerThanked,
)]
final class ReviewAcknowledgement extends ReviewMail {}
