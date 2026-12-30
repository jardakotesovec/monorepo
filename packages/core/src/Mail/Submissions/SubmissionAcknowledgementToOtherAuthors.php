<?php

namespace Pkp\Core\Mail\Submissions;

use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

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

    public static function isEnabledIn(Context $context): bool
    {
        return $context->submission_acknowledgement === 'allAuthors';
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
