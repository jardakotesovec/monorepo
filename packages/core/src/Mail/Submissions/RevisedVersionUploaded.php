<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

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
