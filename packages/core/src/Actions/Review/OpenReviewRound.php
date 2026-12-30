<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\ReviewRoundOpened;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** Begins the next review round of a submission, with its current version. It has no files and reviewers yet. */
final readonly class OpenReviewRound
{
    use LocksSubmission;

    public function handle(Submission $submission, WorkflowStage $stage, ?User $actor): ReviewRound
    {
        return DB::transaction(function () use ($submission, $stage, $actor) {
            // Two editors at the same time must not get the same number.
            $this->lock($submission);

            $round = $submission->reviewRounds()->create([
                'publication_id' => $submission->current_publication_id,
                'stage_id' => $stage,
                'round' => 1 + (int) $submission->reviewRounds()->where('stage_id', $stage)->max('round'),
                'status' => ReviewRoundStatus::PendingReviewers,
            ]);

            ReviewRoundOpened::dispatch($round, $actor);

            return $round;
        });
    }
}
