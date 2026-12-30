<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
