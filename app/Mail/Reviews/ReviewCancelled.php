<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_CANCEL',
    name: 'mailable.reviewCancel.name',
    description: 'mailable.reviewCancel.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewCancelled,
)]
final class ReviewCancelled extends ReviewMail {}
