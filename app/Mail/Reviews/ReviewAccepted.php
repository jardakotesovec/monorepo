<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

/** The reviewer agrees to write the review. */
#[MailType(
    key: 'REVIEW_CONFIRM',
    name: 'mailable.reviewConfirm.name',
    description: 'mailable.reviewConfirm.description',
    groups: [MailGroup::Review],
    from: [Role::Reviewer],
    to: [Role::SectionEditor],
    alternates: true,
    log: EmailLogEvent::ReviewAccepted,
)]
final class ReviewAccepted extends ReviewMail {}
