<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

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
