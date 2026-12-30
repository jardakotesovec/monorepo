<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

/** Advice to the editors who decide. It changes nothing but the state of the round. */
final class Recommendation extends DecisionRules
{
    public function stages(): array
    {
        return [$this->review];
    }

    protected function furtherObstacle(Submission $submission, ?ReviewRound $round): ?StateConflict
    {
        return $submission->stageAssignments()->deciders($this->review)->where('recommend_only', 0)->exists()
            ? null
            : new StateConflict('no_deciding_editor', __('editor.submission.recommendation.noDecidingEditors'));
    }

    public function isRecommendation(): bool
    {
        return true;
    }

    protected function key(): string
    {
        return 'editor.submission.recommend.'.match ($this->kind->like()) {
            DecisionType::RecommendRevisions => 'revisions',
            DecisionType::RecommendResubmission => 'resubmit',
            DecisionType::RecommendDecline => 'decline',
            default => 'accept',
        };
    }

    public function madeLabel(Submission $submission): string
    {
        return __('editor.submission.decision.'.match ($this->kind->like()) {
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
