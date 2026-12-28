<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\HtmlString;

/** A copy of a decision for the authors who did not submit themselves. */
#[MailType(
    key: 'EDITOR_DECISION_NOTIFY_OTHER_AUTHORS',
    name: 'mailable.decision.notifyOtherAuthors.name',
    description: 'mailable.decision.notifyOtherAuthors.description',
    groups: [MailGroup::Submission, MailGroup::Review, MailGroup::Copyediting, MailGroup::Production],
    from: [Role::SectionEditor],
    to: [Role::Author],
    log: EmailLogEvent::EditorToAuthor,
)]
final class OtherAuthorsInformed extends SubmissionMail
{
    /**
     * @param  User  $submittingAuthor  who has got the email itself and has to do what it says
     * @param  string  $message  its text, as HTML
     */
    public function __construct(Submission $submission, private readonly User $submittingAuthor, private readonly string $message)
    {
        parent::__construct($submission);
    }

    public static function isEnabledIn(Journal $journal): bool
    {
        return $journal->notify_all_authors;
    }

    #[Variable('mailable.decision.notifyOtherAuthors.variable.message.description')]
    public function messageToSubmittingAuthor(): HtmlString
    {
        return new HtmlString($this->message);
    }

    #[Variable('emailTemplate.variable.submission.submittingAuthorName')]
    public function submittingAuthorName(): string
    {
        return $this->submittingAuthor->name();
    }
}
