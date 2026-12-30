<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
