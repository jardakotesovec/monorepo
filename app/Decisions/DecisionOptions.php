<?php

namespace App\Decisions;

use App\Access\SubmissionPermission;
use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Models\Submission;
use App\Models\User;

/** What an editor can decide or recommend on a submission in its present stage. */
final class DecisionOptions
{
    /** Reasons that have to do with the stage. Such decisions are not worth mentioning. */
    private const array OUT_OF_PLACE = ['submission_incomplete', 'wrong_stage', 'wrong_status', 'never_done', 'published'];

    /** In the order in which they are offered. */
    private const array TYPES = [
        DecisionType::SendToReview, DecisionType::SkipReview, DecisionType::RevertInitialDecline,
        DecisionType::RequestRevisions, DecisionType::RequestResubmission, DecisionType::Accept,
        DecisionType::NewReviewRound, DecisionType::CancelReviewRound, DecisionType::RevertDecline,
        DecisionType::SendToProduction, DecisionType::BackFromCopyediting, DecisionType::BackFromProduction,
        DecisionType::ReturnToWorkflow, DecisionType::ReturnToDone,
        DecisionType::InitialDecline, DecisionType::Decline,
    ];

    /**
     * What the user has the permission for, possible or not.
     *
     * @return list<DecisionType>
     */
    public static function allowed(User $user, Submission $submission): array
    {
        $access = $user->accessTo($submission);
        $stage = $submission->stage_id;

        return match (true) {
            $access->has(SubmissionPermission::Decide, $stage) => array_values(array_filter(self::TYPES, fn (DecisionType $type) => $type->rules()->isForEditors())),
            ! $access->has(SubmissionPermission::Recommend, $stage) => [],
            // Somebody who only recommends can still begin the review.
            $stage === WorkflowStage::Submission => [DecisionType::SendToReview],
            default => DecisionType::recommendations(),
        };
    }

    /** @return list<PossibleDecision> those that belong to the present stage. One can still have an obstacle, which is then worth telling. */
    public static function of(User $user, Submission $submission): array
    {
        $options = array_map(fn (DecisionType $type) => new PossibleDecision($submission, $type), self::allowed($user, $submission));

        return array_values(array_filter(
            $options,
            fn (PossibleDecision $option) => ! in_array($option->obstacle()?->reason, self::OUT_OF_PLACE, true),
        ));
    }
}
