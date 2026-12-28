<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\SubmissionVariables;
use App\Mail\Variables\TaskVariables;
use App\Models\EditorialTask;
use App\Models\User;
use App\Routing\Page;

/** A new message in a task or discussion. Its text is that of the message. */
#[MailType(
    groups: [MailGroup::Submission, MailGroup::Review, MailGroup::Copyediting, MailGroup::Production],
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer],
    log: EmailLogEvent::TaskNotice,
)]
final class TaskNotice extends SubmissionMail
{
    use Unsubscribable;

    protected const array SOURCES = [JournalVariables::class, SubmissionVariables::class, TaskVariables::class];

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
            : Page::submission($this->submission->journal, $this->submission->id, $this->reader, $this->task->stage_id);
    }

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.discussion';
    }
}
