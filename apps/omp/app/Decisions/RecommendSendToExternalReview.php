<?php

namespace App\Decisions;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

final class RecommendSendToExternalReview extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::InternalReview];
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return $submission->stageAssignments()->deciders(WorkflowStage::InternalReview)->where('recommend_only', 0)->exists()
            ? null
            : new StateConflict('no_deciding_editor', __('editor.submission.recommendation.noDecidingEditors'));
    }

    public function isRecommendation(): bool
    {
        return true;
    }

    protected function key(): string
    {
        return 'editor.submission.recommend.sendExternalReview';
    }

    public function madeLabel(Submission $submission): string
    {
        return __('editor.submission.decision.sendExternalReview');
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
