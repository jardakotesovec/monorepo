<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'REVIEW_DECLINE',
    name: 'mailable.reviewDecline.name',
    description: 'mailable.reviewDecline.description',
    groups: [MailGroup::Review],
    from: [Role::Reviewer],
    to: [Role::SectionEditor],
    log: EmailLogEvent::ReviewDeclined,
)]
final class ReviewDeclined extends ReviewMail {}
