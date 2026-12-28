<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;
use App\Models\Affiliation;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\HtmlString;

/** To authors who are named but did not submit themselves, so that they can object. */
#[MailType(
    key: 'SUBMISSION_ACK_NOT_USER',
    name: 'mailable.submissionAckNotAuthor.name',
    description: 'mailable.submissionAckNotAuthor.description',
    groups: [MailGroup::Submission],
    to: [Role::Author],
    log: EmailLogEvent::SubmissionAcknowledgement,
)]
final class SubmissionAcknowledgementToOtherAuthors extends SubmissionMail
{
    /** @param User|null $submitter null if the system did it */
    public function __construct(Submission $submission, private readonly ?User $submitter)
    {
        parent::__construct($submission);
    }

    public static function isEnabledIn(Journal $journal): bool
    {
        return $journal->submission_acknowledgement === 'allAuthors';
    }

    #[Variable('emailTemplate.variable.authorsWithAffiliation')]
    public function authorsWithAffiliation(): HtmlString
    {
        $publication = $this->submission->loadMissing('currentPublication.contributors.affiliations.organization')->currentPublication;

        return new HtmlString(collect($publication?->contributors)
            ->map(fn (Contributor $contributor) => e($this->enumerate([
                $contributor->name(),
                ...$contributor->affiliations->map(fn (Affiliation $affiliation) => $affiliation->displayName()),
            ])))
            ->implode('<br>'));
    }

    #[Variable('emailTemplate.variable.submitterName')]
    public function submitterName(): string
    {
        return (string) $this->submitter?->name();
    }
}
