<?php

namespace Pkp\Core\Mail\News;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;

/** Tells an editor regularly what is waiting for them. */
#[MailType(
    key: 'EDITORIAL_REMINDER',
    name: 'mailable.editorialReminder.name',
    description: 'mailable.editorialReminder.description',
    to: [Role::SectionEditor],
)]
final class EditorialReminder extends TemplateMail
{
    use Unsubscribable;

    /**
     * @param  int  $assigned  number of active submissions the editor is assigned to
     * @param  list<array{submission: Submission, task: string}>  $waiting  what has to be done where, as plain text
     */
    public function __construct(Context $context, private readonly int $assigned, private readonly array $waiting)
    {
        parent::__construct($context);
    }

    #[Variable('emailTemplate.variable.editorialReminder.outstandingTasks')]
    public function outstandingTasks(): HtmlString
    {
        new Collection(array_column($this->waiting, 'submission'))->loadMissing('currentPublication.contributors');

        return new HtmlString(view('mail.outstanding-tasks', [
            'waiting' => $this->waiting,
            'url' => fn (Submission $submission) => $this->page('dashboard/editorial', ['workflowSubmissionId' => $submission->id]),
        ])->render());
    }

    #[Variable('emailTemplate.variable.editorialReminder.numberOfSubmissions')]
    public function numberOfSubmissions(): string
    {
        return (string) $this->assigned;
    }

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.automated';
    }

    /** It comes from the context, not from the person behind its address. */
    protected function senderName(): string
    {
        return (string) $this->context()?->name;
    }
}
