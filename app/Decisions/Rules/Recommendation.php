<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Models\ReviewRound;
use App\Models\Submission;

/** Advice to the editors who decide. It changes nothing but the state of the round. */
final class Recommendation extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Review];
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return $submission->stageAssignments()->deciders(WorkflowStage::Review)->where('recommend_only', 0)->exists()
            ? null
            : new StateConflict('no_deciding_editor', __('editor.submission.recommendation.noDecidingEditors'));
    }

    protected function key(): string
    {
        return 'editor.submission.recommend.'.match ($this->type) {
            DecisionType::RecommendRevisions => 'revisions',
            DecisionType::RecommendResubmission => 'resubmit',
            DecisionType::RecommendDecline => 'decline',
            default => 'accept',
        };
    }

    public function madeLabel(Submission $submission): string
    {
        return __('editor.submission.decision.'.match ($this->type) {
            DecisionType::RecommendRevisions => 'requestRevisions',
            DecisionType::RecommendResubmission => 'resubmit',
            DecisionType::RecommendDecline => 'decline',
            default => 'accept',
        });
    }

    public function completedLabel(): string
    {
        return __('editor.submission.recommend.completed');
    }

    public function completedDescription(string $title): string
    {
        return __('editor.submission.recommend.completed.description');
    }
}
