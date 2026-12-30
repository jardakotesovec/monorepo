<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'REVIEW_REMIND',
    name: 'mailable.reviewRemind.name',
    description: 'mailable.reviewRemind.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewerReminded,
)]
final class ReviewReminder extends ReviewMail
{
    use SignsReviewerIn;
}
