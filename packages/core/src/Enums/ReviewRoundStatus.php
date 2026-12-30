<?php

namespace Pkp\Core\Enums;

/** Where a review round stands, stored in review_rounds.status. */
enum ReviewRoundStatus: int
{
    case RevisionsRequested = 1;
    case ResubmissionRequested = 2;

    /** The internal review of a press is over, others are asked now. */
    case SentToExternalReview = 3;
    case Accepted = 4;
    case Declined = 5;
    case PendingReviewers = 6;
    case PendingReviews = 7;

    /** At least one review waits to be read by an editor. */
    case ReviewsReady = 8;

    /** All reviews are confirmed by an editor. */
    case ReviewsCompleted = 9;
    case ReviewsOverdue = 10;
    case RevisionsSubmitted = 11;
    case PendingRecommendations = 12;
    case RecommendationsReady = 13;
    case RecommendationsCompleted = 14;
    case ResubmissionSubmitted = 15;

    /** The submission came back from copyediting. */
    case ReturnedToReview = 16;

    /** Decided. What happens to the reviews does not change it any more. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Accepted, self::Declined, self::SentToExternalReview], true);
    }

    /** The authors were asked for a new version, whether it has come or not. */
    public function awaitsRevisions(): bool
    {
        return in_array($this, [
            self::RevisionsRequested, self::RevisionsSubmitted, self::ResubmissionRequested, self::ResubmissionSubmitted,
        ], true);
    }

    /** What the authors find in their notifications as long as they have to send something. */
    public function request(): ?NotificationType
    {
        return match ($this) {
            self::RevisionsRequested => NotificationType::DecisionRequestRevisions,
            self::ResubmissionRequested => NotificationType::DecisionRequestResubmission,
            default => null,
        };
    }

    /** The same request, with or without an answer of the authors. */
    public function withRevisions(bool $submitted): self
    {
        return match ($this) {
            self::RevisionsRequested, self::RevisionsSubmitted => $submitted ? self::RevisionsSubmitted : self::RevisionsRequested,
            self::ResubmissionRequested, self::ResubmissionSubmitted => $submitted ? self::ResubmissionSubmitted : self::ResubmissionRequested,
            default => $this,
        };
    }

    /** Translation key. */
    public function label(bool $forAuthor = false): string
    {
        // Authors are told that there is something to wait for, not who has to do it.
        if ($forAuthor && in_array($this, [self::ReviewsReady, self::ReviewsOverdue], true)) {
            return $this === self::ReviewsReady ? 'author.submission.roundStatus.reviewsReady' : 'author.submission.roundStatus.reviewOverdue';
        }

        return 'editor.submission.roundStatus.'.match ($this) {
            self::RevisionsRequested => 'revisionsRequested',
            self::ResubmissionRequested => 'resubmitForReview',
            self::SentToExternalReview => 'sentToExternal',
            self::Accepted => 'accepted',
            self::Declined => 'declined',
            self::PendingReviewers => 'pendingReviewers',
            self::PendingReviews => 'pendingReviews',
            self::ReviewsReady => 'reviewsReady',
            self::ReviewsCompleted => 'reviewsCompleted',
            self::ReviewsOverdue => 'reviewOverdue',
            self::RevisionsSubmitted => 'revisionsSubmitted',
            self::PendingRecommendations => 'pendingRecommendations',
            self::RecommendationsReady => 'recommendationsReady',
            self::RecommendationsCompleted => 'recommendationsCompleted',
            self::ResubmissionSubmitted => 'submissionResubmitted',
            self::ReturnedToReview => 'returnedToReview',
        };
    }
}
