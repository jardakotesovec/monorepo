<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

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
