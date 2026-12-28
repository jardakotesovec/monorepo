<?php

namespace App\Mail\Submissions;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\Decisions\AsksAuthorsToRespond;
use App\Mail\Decisions\ReviewerComments;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Models\ReviewRound;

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
