<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;

#[MailType(
    key: 'REVIEW_RESPONSE_OVERDUE_AUTO',
    name: 'mailable.reviewResponseOverdueAuto.name',
    description: 'mailable.reviewResponseOverdueAuto.description',
    groups: [MailGroup::Review],
    to: [Role::Reviewer],
    log: EmailLogEvent::ReviewerRemindedAutomatically,
)]
final class AutomaticResponseReminder extends ReviewMail
{
    use SignsReviewerIn;

    #[Variable]
    public function passwordResetUrl(): string
    {
        return $this->lostPasswordUrl();
    }
}
