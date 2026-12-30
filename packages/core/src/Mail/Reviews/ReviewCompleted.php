<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
