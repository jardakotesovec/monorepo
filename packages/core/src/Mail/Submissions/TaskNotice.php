<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Mail\Variables\TaskVariables;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;

/** A new message in a task or discussion. Its text is that of the message. */
#[MailType(
    groups: [MailGroup::Submission, MailGroup::Review, MailGroup::Copyediting, MailGroup::Production],
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer],
    log: EmailLogEvent::TaskNotice,
)]
final class TaskNotice extends SubmissionMail
{
    use Unsubscribable;

    protected const array SOURCES = [ContextVariables::class, SubmissionVariables::class, TaskVariables::class];

    private ?User $reader = null;

    public function __construct(private readonly EditorialTask $task)
    {
        parent::__construct($task->loadMissing('submission')->submission, new TaskVariables($task));
    }

    /** Everybody who takes part has another page of the submission. */
    public function readBy(User $reader): self
    {
        $this->reader = $reader;

        return $this;
    }

    #[Variable('emailTemplate.variable.submission.submissionUrl')]
    public function submissionUrl(): string
    {
        return $this->reader === null
            ? new SubmissionVariables($this->submission)->submissionUrl()
            : Page::submission($this->submission->context, $this->submission->id, $this->reader, $this->task->stage_id);
    }

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.discussion';
    }
}
