<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
