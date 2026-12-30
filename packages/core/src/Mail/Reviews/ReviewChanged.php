<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

/** An editor changed the dates, files or type of the review. */
#[MailType(
    key: 'REVIEW_EDIT',
    name: 'mailable.editReviewNotify.name',
    description: 'mailable.editReviewNotify.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    log: EmailLogEvent::ReviewAssignmentChanged,
)]
final class ReviewChanged extends ReviewMail
{
    use Unsubscribable;

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.automated';
    }
}
