<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_REQUEST',
    name: 'mailable.reviewRequest.name',
    description: 'mailable.reviewRequest.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewRequested,
)]
final class ReviewRequest extends ReviewMail
{
    use SignsReviewerIn;
}
