<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;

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
