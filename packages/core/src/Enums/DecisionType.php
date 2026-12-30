<?php

namespace Pkp\Core\Enums;

use Pkp\Core\Decisions\DecisionKind;

/** The decisions that are the same in all applications. They ask Decisions, which can have more. */
enum DecisionType: int implements DecisionKind
{
    case Accept = 2;
    case SendToReview = 3;
    case RequestRevisions = 4;

    /** Revisions that go through another review round. */
    case RequestResubmission = 5;
    case Decline = 6;
    case SendToProduction = 7;

    /** Declined without a review. */
    case InitialDecline = 8;
    case RecommendAccept = 9;
    case RecommendRevisions = 10;
    case RecommendResubmission = 11;
    case RecommendDecline = 12;
    case NewReviewRound = 14;
    case RevertDecline = 15;
    case RevertInitialDecline = 16;

    /** Accepted without a review. */
    case SkipReview = 17;
    case BackFromProduction = 29;
    case BackFromCopyediting = 30;
    case CancelReviewRound = 31;
    case MoveToDone = 33;
    case ReturnToWorkflow = 34;
    case ReturnToDone = 35;

    public function like(): self
    {
        return $this;
    }
}
