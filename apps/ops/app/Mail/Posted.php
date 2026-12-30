<?php

namespace App\Mail;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Models\Context as Server;

/** The first version of a preprint is online. */
#[MailType(
    key: 'POSTED_ACK',
    name: 'mailable.postedAck.name',
    description: 'mailable.postedAck.description',
    groups: [MailGroup::Production],
    to: [Role::Author],
    log: EmailLogEvent::PostedAcknowledgement,
)]
final class Posted extends SubmissionMail
{
    use Unsubscribable;

    public static function isEnabledIn(Server $context): bool
    {
        return $context->posted_acknowledgement;
    }

    /** In this email it has always been the page for readers. */
    #[Variable('emailTemplate.variable.submission.submissionPublishedUrl')]
    public function submissionUrl(): string
    {
        return new SubmissionVariables($this->submission)->submissionPublishedUrl();
    }
}
