<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_RESEND_REQUEST',
    name: 'mailable.reviewerResendRequest.name',
    description: 'mailable.reviewerResendRequest.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewRequestResent,
)]
final class ReviewRequestResent extends ReviewMail
{
    use SignsReviewerIn;
}
