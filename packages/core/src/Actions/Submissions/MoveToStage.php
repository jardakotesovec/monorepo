<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Review\OpenReviewRound;
use Pkp\Core\Actions\Review\UpdateReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Takes a submission to another stage of the workflow, without a decision and
 * without asking whether that makes sense. See RecordDecision for editors.
 */
final readonly class MoveToStage
{
    public function __construct(private OpenReviewRound $openRound, private UpdateReviewRoundStatus $updateRound) {}

    public function handle(Submission $submission, WorkflowStage $stage, ?User $actor = null): void
    {
        $from = $submission->stage_id;

        if ($from === $stage) {
            return;
        }

        DB::transaction(function () use ($submission, $stage, $from, $actor) {
            $submission->update(['stage_id' => $stage]);

            if ($stage->isReview()) {
                $round = $submission->reviewRounds()->where('stage_id', $stage)->newestFirst()->first();
                $round ? $this->updateRound->handle($round) : $this->openRound->handle($submission, $stage, $actor);
            }

            SubmissionStageChanged::dispatch($submission, $from, $actor);
        });
    }
}
