<?php

namespace Pkp\Core\Mail\Submissions;

use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Models\Context;

/** To the author who submitted. */
#[MailType(
    key: 'SUBMISSION_ACK',
    name: 'mailable.submissionAck.name',
    description: 'mailable.submissionAck.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    log: EmailLogEvent::SubmissionAcknowledgement,
)]
final class SubmissionAcknowledgement extends SubmissionMail
{
    public static function isEnabledIn(Context $context): bool
    {
        return $context->submission_acknowledgement !== 'off';
    }

    #[Variable]
    public function editorialContactSignature(): HtmlString
    {
        return new ContextVariables($this->submission->context)->contextSignature();
    }
}
