<?php

namespace App\Actions\Review;

use App\Actions\Decisions\SendLetterToAuthors;
use App\Activity\ActivityLog;
use App\Decisions\Letter;
use App\Enums\SubmissionLogEvent;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Mail\Submissions\AuthorResponseRequested;
use App\Models\ReviewRound;
use App\Models\User;
use App\Review\AuthorResponseRules;
use App\Submissions\AssignedAuthors;
use Illuminate\Support\Facades\DB;

/** Asks the authors to answer the reviews of a round. */
final readonly class RequestAuthorResponse
{
    public function __construct(private SendLetterToAuthors $letters, private ActivityLog $log) {}

    public function handle(ReviewRound $round, User $editor, Letter $letter): void
    {
        DB::transaction(function () use ($round, $editor, $letter) {
            ReviewRound::lockRow($round->id);
            $round->refresh();

            if (! AuthorResponseRules::isReady($round)) {
                throw new StateConflict('reviews_not_confirmed', __('api.reviewRound.422.reviewAssignments'));
            }

            if (! AuthorResponseRules::canRequest($round)) {
                throw new StateConflict('already_requested', __('submission.reviewRound.authorResponse.alreadyRequested'));
            }

            $authors = AssignedAuthors::of($round->submission, WorkflowStage::Review);

            if ($authors->isEmpty()) {
                throw new StateConflict('no_authors', __('editor.submission.reviewRound.authorResponse.noActiveAuthors'));
            }

            $round->update(['is_author_response_requested' => true, 'date_author_response_requested' => now()]);
            $this->letters->handle($round->submission, $authors, $letter, fn () => new AuthorResponseRequested($round), $editor);

            $this->log->record($round->submission, SubmissionLogEvent::AuthorResponseRequested, $editor, [
                'editor_name' => $editor->name(),
                'review_round_id' => $round->id,
                'review_round_number' => $round->round,
            ]);
        });
    }
}
