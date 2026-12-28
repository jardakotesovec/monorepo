<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_REMIND_AUTO',
    name: 'mailable.reviewRemindAuto.name',
    description: 'mailable.reviewRemindAuto.description',
    groups: [MailGroup::Review],
    to: [Role::Reviewer],
    log: EmailLogEvent::ReviewerRemindedAutomatically,
)]
final class AutomaticReviewReminder extends ReviewMail
{
    use SignsReviewerIn;
}
