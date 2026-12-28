<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEWER_UNASSIGN',
    name: 'mailable.reviewerUnassign.name',
    description: 'mailable.reviewerUnassign.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewerUnassigned,
)]
final class ReviewerUnassigned extends ReviewMail {}
