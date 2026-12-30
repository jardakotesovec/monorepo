<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
