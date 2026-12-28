<?php

namespace App\Actions\Submissions;

use App\Actions\Review\OpenReviewRound;
use App\Actions\Review\UpdateReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Events\SubmissionStageChanged;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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

            if ($stage === WorkflowStage::Review) {
                $round = $submission->currentReviewRound()->first();
                $round ? $this->updateRound->handle($round) : $this->openRound->handle($submission, $actor);
            }

            SubmissionStageChanged::dispatch($submission, $from, $actor);
        });
    }
}
