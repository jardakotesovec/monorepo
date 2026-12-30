<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
