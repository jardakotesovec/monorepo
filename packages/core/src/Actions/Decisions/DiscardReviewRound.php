<?php

namespace Pkp\Core\Actions\Decisions;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Actions\Review\WithdrawReviewer;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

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
