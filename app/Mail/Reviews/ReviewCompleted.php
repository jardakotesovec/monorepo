<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_COMPLETE',
    name: 'mailable.reviewCompleteNotifyEditors.name',
    description: 'mailable.reviewCompleteNotifyEditors.description',
    groups: [MailGroup::Review],
    from: [Role::Reviewer],
    to: [Role::SectionEditor],
    log: EmailLogEvent::ReviewCompleted,
)]
final class ReviewCompleted extends ReviewMail
{
    use Unsubscribable;

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.automated';
    }
}
