<?php

namespace App\Actions\Decisions;

use App\Actions\Files\DeleteSubmissionFile;
use App\Actions\Review\WithdrawReviewer;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Support\Facades\DB;

/** Deletes a round in which nobody has reviewed, with its requests and files. */
final readonly class DiscardReviewRound
{
    public function __construct(
        private WithdrawReviewer $withdraw,
        private DeleteSubmissionFile $deleteFile,
        private Notifier $notifier,
    ) {}

    public function handle(ReviewRound $round, User $editor): void
    {
        DB::transaction(function () use ($round, $editor) {
            $submission = $round->submission()->firstOrFail();

            foreach ($round->reviewAssignments()->with(['reviewer', 'reviewRound'])->get() as $review) {
                $review->setRelation('submission', $submission);
                $this->discard($review, $editor);
            }

            $round->files()->get()->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file->setRelation('submission', $submission), $editor));
            $this->notifier->clear($round);
            // The decision to cancel the round belongs to the submission. Those that were taken in the round go with it.
            $round->delete();
        });
    }

    private function discard(ReviewAssignment $review, User $editor): void
    {
        if (! $review->declined && ! $review->cancelled) {
            $this->withdraw->unassign($review, $editor, null);

            return;
        }

        $review->attachments()->get()->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file->setRelation('submission', $review->submission), $editor));
        $review->comments()->delete();
        $review->delete();
    }
}
