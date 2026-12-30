<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'REVIEW_REQUEST_SUBSEQUENT',
    name: 'mailable.reviewRequestSubsequent.name',
    description: 'mailable.reviewRequestSubsequent.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewRequestedAgain,
)]
final class ReviewRequestForNewRound extends ReviewMail
{
    use SignsReviewerIn;
}
