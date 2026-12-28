<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;
use App\Models\Submission;
use App\Models\User;

#[MailType(
    key: 'REVISED_VERSION_NOTIFY',
    name: 'mailable.revisedVersionNotify.name',
    description: 'mailable.revisedVersionNotify.description',
    groups: [MailGroup::Review],
    to: [Role::SectionEditor],
    log: EmailLogEvent::RevisedVersionNotice,
)]
final class RevisedVersionUploaded extends SubmissionMail
{
    public function __construct(Submission $submission, private readonly User $uploader)
    {
        parent::__construct($submission);
        $this->sentBy($uploader);
    }

    #[Variable('emailTemplate.variable.submitterName')]
    public function submitterName(): string
    {
        return $this->uploader->name();
    }
}
