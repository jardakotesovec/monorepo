<?php

namespace Pkp\Core\Mail\Submissions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Decisions\AsksAuthorsToRespond;
use Pkp\Core\Mail\Decisions\ReviewerComments;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Models\ReviewRound;

/** Asks the authors to answer the comments of the reviewers. */
#[MailType(
    key: 'REQUEST_REVIEW_ROUND_AUTHOR_RESPONSE',
    name: 'mailable.reviewRound.requestAuthorResponse.name',
    description: 'mailable.reviewRound.requestAuthorResponse.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class AuthorResponseRequested extends SubmissionMail
{
    use AsksAuthorsToRespond, ReviewerComments;

    public function __construct(private readonly ReviewRound $reviewRound)
    {
        parent::__construct($reviewRound->loadMissing('submission')->submission);
    }

    protected function reviewRoundId(): int
    {
        return $this->reviewRound->id;
    }

    protected function onlyConfirmedReviews(): bool
    {
        return true;
    }
}
