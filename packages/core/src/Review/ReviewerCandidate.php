<?php

namespace Pkp\Core\Review;

use Pkp\Core\Models\User;

/** Somebody who could review a submission, with what an editor should know before asking. */
final readonly class ReviewerCandidate
{
    public function __construct(
        /** With the columns of ReviewerCandidates::statistics(). */
        public User $user,
        /** Is asked already in this round, with whatever result. */
        public bool $isAssigned,
        /** Finished a review in the round before. */
        public bool $reviewedPreviousRound,
        /** Can see who wrote the submission, so the review would not be anonymous. */
        public bool $knowsAuthors,
        public bool $sharesAffiliation,
    ) {}
}
