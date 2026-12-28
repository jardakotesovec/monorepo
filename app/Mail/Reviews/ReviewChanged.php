<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
