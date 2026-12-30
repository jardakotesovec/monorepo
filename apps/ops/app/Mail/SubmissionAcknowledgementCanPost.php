<?php

namespace App\Mail;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Models\Context as Server;

/** In place of SubmissionAcknowledgement, to authors who can post by themselves. */
#[MailType(
    key: 'SUBMISSION_ACK_CAN_POST',
    name: 'mailable.submissionAckCanPost.name',
    description: 'mailable.submissionAckCanPost.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    log: EmailLogEvent::SubmissionAcknowledgement,
)]
final class SubmissionAcknowledgementCanPost extends SubmissionMail
{
    public static function isEnabledIn(Server $context): bool
    {
        return $context->authors_can_post && SubmissionAcknowledgement::isEnabledIn($context);
    }
}
