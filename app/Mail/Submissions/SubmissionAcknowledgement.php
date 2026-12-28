<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;
use App\Mail\Variables\JournalVariables;
use App\Models\Journal;
use Illuminate\Support\HtmlString;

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
    public static function isEnabledIn(Journal $journal): bool
    {
        return $journal->submission_acknowledgement !== 'off';
    }

    #[Variable]
    public function editorialContactSignature(): HtmlString
    {
        return new JournalVariables($this->submission->journal)->contextSignature();
    }
}
