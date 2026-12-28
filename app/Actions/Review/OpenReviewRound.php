<?php

namespace App\Actions\Review;

use App\Actions\Concerns\LocksSubmission;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Events\ReviewRoundOpened;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Begins the next review round of a submission, with its current version. It has no files and reviewers yet. */
final readonly class OpenReviewRound
{
    use LocksSubmission;

    public function handle(Submission $submission, ?User $actor): ReviewRound
    {
        return DB::transaction(function () use ($submission, $actor) {
            // Two editors at the same time must not get the same number.
            $this->lock($submission);

            $round = $submission->reviewRounds()->create([
                'publication_id' => $submission->current_publication_id,
                'stage_id' => WorkflowStage::Review,
                'round' => 1 + (int) $submission->reviewRounds()->where('stage_id', WorkflowStage::Review)->max('round'),
                'status' => ReviewRoundStatus::PendingReviewers,
            ]);

            ReviewRoundOpened::dispatch($round, $actor);

            return $round;
        });
    }
}
