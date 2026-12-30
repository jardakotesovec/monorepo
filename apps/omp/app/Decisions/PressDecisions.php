<?php

namespace App\Decisions;

use App\Enums\PressDecision;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Decisions\Rules;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\WorkflowStage;

/** The workflow of a press: the usual one with an internal review before the external one. */
final class PressDecisions
{
    public static function all(): Decisions
    {
        $internal = WorkflowStage::InternalReview;

        return new Decisions([
            // Submission
            new SendToInternalReview(PressDecision::SendToInternalReview),
            new Rules\SendToReview(PressDecision::SkipInternalReview),
            new Rules\SkipReview(DecisionType::SkipReview),
            new Rules\RevertInitialDecline(DecisionType::RevertInitialDecline),

            // Internal review
            new Rules\RequestRevisions(PressDecision::RequestRevisionsInternal, $internal),
            new Rules\RequestResubmission(PressDecision::RequestResubmissionInternal, $internal),
            new SendToExternalReview(DecisionType::SendToReview),
            new Rules\Accept(PressDecision::AcceptInternal, $internal),
            new Rules\NewReviewRound(PressDecision::NewInternalReviewRound, $internal),
            new Rules\CancelReviewRound(PressDecision::CancelInternalReviewRound, $internal),
            new Rules\RevertDecline(PressDecision::RevertDeclineInternal, $internal),

            // External review
            new Rules\RequestRevisions(DecisionType::RequestRevisions),
            new Rules\RequestResubmission(DecisionType::RequestResubmission),
            new Rules\Accept(DecisionType::Accept),
            new Rules\NewReviewRound(DecisionType::NewReviewRound),
            new Rules\CancelReviewRound(DecisionType::CancelReviewRound),
            new Rules\RevertDecline(DecisionType::RevertDecline),

            // Afterwards
            new Rules\SendToProduction(DecisionType::SendToProduction),
            new Rules\BackFromCopyediting(DecisionType::BackFromCopyediting),
            new Rules\BackFromProduction(DecisionType::BackFromProduction),
            new Rules\ReturnToWorkflow(DecisionType::ReturnToWorkflow),
            new Rules\ReturnToDone(DecisionType::ReturnToDone),
            new Rules\MoveToDone(DecisionType::MoveToDone),

            new Rules\InitialDecline(DecisionType::InitialDecline),
            new Rules\Decline(PressDecision::DeclineInternal, $internal),
            new Rules\Decline(DecisionType::Decline),

            new Rules\Recommendation(PressDecision::RecommendRevisionsInternal, $internal),
            new Rules\Recommendation(PressDecision::RecommendResubmissionInternal, $internal),
            new Rules\Recommendation(PressDecision::RecommendAcceptInternal, $internal),
            new Rules\Recommendation(PressDecision::RecommendDeclineInternal, $internal),
            new RecommendSendToExternalReview(PressDecision::RecommendSendToExternalReview, $internal),
            new Rules\Recommendation(DecisionType::RecommendRevisions),
            new Rules\Recommendation(DecisionType::RecommendResubmission),
            new Rules\Recommendation(DecisionType::RecommendAccept),
            new Rules\Recommendation(DecisionType::RecommendDecline),
        ]);
    }
}
