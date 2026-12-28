<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

#[MailType(
    key: 'REVIEW_REINSTATE',
    name: 'mailable.reviewerReinstate.name',
    description: 'mailable.reviewerReinstate.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::ReviewReinstated,
)]
final class ReviewReinstated extends ReviewMail
{
    use SignsReviewerIn;
}
