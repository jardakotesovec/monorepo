<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Decisions\SendLetterToAuthors;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Decisions\Letter;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Submissions\AuthorResponseRequested;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\User;
use Pkp\Core\Review\AuthorResponseRules;
use Pkp\Core\Submissions\AssignedAuthors;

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

            $authors = AssignedAuthors::of($round->submission, $round->stage_id);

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
