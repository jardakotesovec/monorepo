<?php

namespace Pkp\Core\Decisions;

use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** What an editor can decide or recommend on a submission in its present stage. */
final class DecisionOptions
{
    /** Reasons that have to do with the stage. Such decisions are not worth mentioning. */
    private const array OUT_OF_PLACE = ['submission_incomplete', 'wrong_stage', 'wrong_status', 'never_done', 'published'];

    /**
     * What the user has the permission for, possible or not.
     *
     * @return list<DecisionKind>
     */
    public static function allowed(User $user, Submission $submission): array
    {
        $access = $user->accessTo($submission);
        $stage = $submission->stage_id;
        $decisions = app(Decisions::class);

        return match (true) {
            $access->has(SubmissionPermission::Decide, $stage) => array_column(array_filter(
                $decisions->rules, fn (DecisionRules $rules) => $rules->isForEditors() && ! $rules->isRecommendation(),
            ), 'kind'),
            ! $access->has(SubmissionPermission::Recommend, $stage) => [],
            // Somebody who only recommends can still begin the review, but not pass over the first one where there are two.
            $stage === WorkflowStage::Submission => array_slice($decisions->like(DecisionType::SendToReview), 0, 1),
            default => $decisions->recommendations(),
        };
    }

    /** @return list<PossibleDecision> those that belong to the present stage. One can still have an obstacle, which is then worth telling. */
    public static function of(User $user, Submission $submission): array
    {
        $options = array_map(fn (DecisionKind $type) => new PossibleDecision($submission, $type), self::allowed($user, $submission));

        return array_values(array_filter(
            $options,
            fn (PossibleDecision $option) => ! in_array($option->obstacle()?->reason, self::OUT_OF_PLACE, true),
        ));
    }
}
