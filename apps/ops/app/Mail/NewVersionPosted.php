<?php

namespace App\Mail;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Models\Context as Server;

/** Another version of a preprint is online. */
#[MailType(
    key: 'POSTED_NEW_VERSION_ACK',
    name: 'mailable.postedNewVersionAck.name',
    description: 'mailable.postedNewVersionAck.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    log: EmailLogEvent::PostedAcknowledgement,
)]
final class NewVersionPosted extends SubmissionMail
{
    use Unsubscribable;

    public static function isEnabledIn(Server $context): bool
    {
        return $context->posted_acknowledgement;
    }
}
