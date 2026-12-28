<?php

namespace App\Enums;

use App\Decisions\DecisionRules;
use App\Decisions\Rules;

/** What an editor decided or recommended, stored in edit_decisions.decision. */
enum DecisionType: int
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

    /** When it can be taken, what it changes and what belongs to it. */
    public function rules(): DecisionRules
    {
        return match ($this) {
            self::SendToReview => new Rules\SendToReview($this),
            self::SkipReview => new Rules\SkipReview($this),
            self::InitialDecline => new Rules\InitialDecline($this),
            self::RevertInitialDecline => new Rules\RevertInitialDecline($this),
            self::Accept => new Rules\Accept($this),
            self::RequestRevisions => new Rules\RequestRevisions($this),
            self::RequestResubmission => new Rules\RequestResubmission($this),
            self::NewReviewRound => new Rules\NewReviewRound($this),
            self::CancelReviewRound => new Rules\CancelReviewRound($this),
            self::Decline => new Rules\Decline($this),
            self::RevertDecline => new Rules\RevertDecline($this),
            self::RecommendAccept, self::RecommendRevisions, self::RecommendResubmission, self::RecommendDecline => new Rules\Recommendation($this),
            self::SendToProduction => new Rules\SendToProduction($this),
            self::BackFromCopyediting => new Rules\BackFromCopyediting($this),
            self::BackFromProduction => new Rules\BackFromProduction($this),
            self::MoveToDone => new Rules\MoveToDone($this),
            self::ReturnToWorkflow => new Rules\ReturnToWorkflow($this),
            self::ReturnToDone => new Rules\ReturnToDone($this),
        };
    }

    /** Advice to the deciding editor. It does not move the submission. */
    public function isRecommendation(): bool
    {
        return in_array($this, self::recommendations(), true);
    }

    /** @return list<self> */
    public static function recommendations(): array
    {
        return [self::RecommendRevisions, self::RecommendResubmission, self::RecommendAccept, self::RecommendDecline];
    }
}
