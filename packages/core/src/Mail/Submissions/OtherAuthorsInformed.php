<?php

namespace Pkp\Core\Mail\Submissions;

use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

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

    public static function isEnabledIn(Context $context): bool
    {
        return $context->notify_all_authors;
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
