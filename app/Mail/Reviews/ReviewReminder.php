<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
