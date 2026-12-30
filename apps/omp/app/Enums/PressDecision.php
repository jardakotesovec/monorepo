<?php

namespace App\Enums;

use Pkp\Core\Decisions\DecisionKind;
use Pkp\Core\Enums\DecisionType;

/**
 * What editors decide in a press besides the decisions of the core, which has those of the external review. The numbers
 * are stored in edit_decisions.
 */
enum PressDecision: int implements DecisionKind
{
    case SendToInternalReview = 1;
    case RecommendSendToExternalReview = 13;

    /** Straight from the submission to the external review. */
    case SkipInternalReview = 18;
    case AcceptInternal = 19;
    case RequestRevisionsInternal = 20;
    case RequestResubmissionInternal = 21;
    case DeclineInternal = 22;
    case RecommendAcceptInternal = 23;
    case RecommendRevisionsInternal = 24;
    case RecommendResubmissionInternal = 25;
    case RecommendDeclineInternal = 26;
    case RevertDeclineInternal = 27;
    case NewInternalReviewRound = 28;
    case CancelInternalReviewRound = 32;

    public function like(): ?DecisionType
    {
        return match ($this) {
            self::SendToInternalReview, self::SkipInternalReview => DecisionType::SendToReview,
            self::AcceptInternal => DecisionType::Accept,
            self::RequestRevisionsInternal => DecisionType::RequestRevisions,
            self::RequestResubmissionInternal => DecisionType::RequestResubmission,
            self::DeclineInternal => DecisionType::Decline,
            self::RecommendAcceptInternal => DecisionType::RecommendAccept,
            self::RecommendRevisionsInternal => DecisionType::RecommendRevisions,
            self::RecommendResubmissionInternal => DecisionType::RecommendResubmission,
            self::RecommendDeclineInternal => DecisionType::RecommendDecline,
            self::RevertDeclineInternal => DecisionType::RevertDecline,
            self::NewInternalReviewRound => DecisionType::NewReviewRound,
            self::CancelInternalReviewRound => DecisionType::CancelReviewRound,
            self::RecommendSendToExternalReview => null,
        };
    }
}
