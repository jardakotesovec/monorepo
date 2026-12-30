<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\User;
use Pkp\Core\Review\AuthorResponseRules;
use Pkp\Core\Review\ReviewRoundProgress;

/** The answer of the authors to the reviews of a round: one for all of them. Editors can correct, confirm and delete it. */
final readonly class SaveAuthorResponse
{
    public function __construct(private ReviewRoundProgress $progress, private ActivityLog $log) {}

    /**
     * @param  array<string, string>  $text  by locale
     * @param  list<int>  $contributorIds  in whose name it is given
     */
    public function submit(ReviewRound $round, array $text, array $contributorIds, User $author): ReviewRoundAuthorResponse
    {
        return DB::transaction(function () use ($round, $text, $contributorIds, $author) {
            // Two authors at the same time: the second one is told that there is an answer.
            ReviewRound::lockRow($round->id);
            $round->refresh()->unsetRelation('authorResponse')->load('authorResponse');

            if ($round->authorResponse !== null) {
                throw new StateConflict('already_answered', __('submission.reviewRound.authorResponse.alreadySubmitted'));
            }

            if (! AuthorResponseRules::canRespond($round, $this->progress->of($round))) {
                throw new StateConflict('not_requested', __('submission.reviewRound.authorResponse.notRequested'));
            }

            $response = $round->authorResponse()->create(['user_id' => $author->id, 'text' => $text]);
            $response->contributors()->attach($contributorIds);
            $this->record($round, $response, SubmissionLogEvent::AuthorResponseSubmitted, $author, [
                'data' => ['changes' => [$this->change('authorResponse', null, $text), $this->change('associatedAuthors', null, $this->names($response))]],
            ]);

            return $response->refresh();
        });
    }

    /**
     * @param  array<string, string|null>|null  $text  the languages that change
     * @param  list<int>|null  $contributorIds  as they are if null
     */
    public function correct(ReviewRound $round, ReviewRoundAuthorResponse $response, ?array $text, ?array $contributorIds, User $editor): void
    {
        DB::transaction(function () use ($round, $response, $text, $contributorIds, $editor) {
            $before = $response->text->all();
            $namesBefore = $this->names($response);
            $changes = [];
            $response->patch($text === null ? [] : ['text' => $text]);

            if ($response->isDirty()) {
                $changes[] = $this->change('authorResponse', $before, $response->text->all());
            }

            if ($contributorIds !== null && array_filter($response->contributors()->sync($contributorIds)) !== []) {
                $changes[] = $this->change('associatedAuthors', $namesBefore, $this->names($response));
            }

            if ($changes !== []) {
                $response->fill(['last_modified_by_id' => $editor->id])->save();
                $this->record($round, $response, SubmissionLogEvent::AuthorResponseModified, $editor, ['data' => ['changes' => $changes]]);
            }
        });
    }

    /** Confirm it, or take the confirmation back. Only a confirmed one can be public. */
    public function confirm(ReviewRound $round, ReviewRoundAuthorResponse $response, bool $confirmed, User $editor): void
    {
        if (! $confirmed && $response->date_confirmed === null && $response->date_reverted === null) {
            throw new StateConflict('not_confirmed', __('api.reviewRound.422.authorResponse.revert'));
        }

        if ($response->isConfirmed() === $confirmed) {
            return;
        }

        DB::transaction(function () use ($round, $response, $confirmed, $editor) {
            $response->update([
                'date_confirmed' => $confirmed ? now() : null,
                'date_reverted' => $confirmed ? null : now(),
                'confirmation_changed_by_user_id' => $editor->id,
            ]);
            $this->record($round, $response, $confirmed ? SubmissionLogEvent::AuthorResponseConfirmed : SubmissionLogEvent::AuthorResponseUnconfirmed, $editor);
        });
    }

    /** The authors can be asked again. */
    public function delete(ReviewRound $round, ReviewRoundAuthorResponse $response, User $editor): void
    {
        DB::transaction(function () use ($round, $response, $editor) {
            $response->delete();
            $round->update(['is_author_response_requested' => false, 'date_author_response_requested' => null]);
            $this->record($round, $response, SubmissionLogEvent::AuthorResponseDeleted, $editor);
        });
    }

    /** @param array<string, mixed> $data */
    private function record(ReviewRound $round, ReviewRoundAuthorResponse $response, SubmissionLogEvent $event, User $actor, array $data = []): void
    {
        $this->log->record($round->submission, $event, $actor, [
            ...$data,
            'editor_name' => $actor->name(),
            'author_response_id' => $response->id,
            'review_round_id' => $round->id,
            'review_round_number' => $round->round,
        ]);
    }

    /** @return list<string> of those in whose name it is given */
    private function names(ReviewRoundAuthorResponse $response): array
    {
        return $response->contributors()->get()->map(fn (Contributor $contributor) => $contributor->name())->values()->all();
    }

    /**
     * @param  'authorResponse'|'associatedAuthors'  $field
     * @param  array<int|string, string>|null  $before
     * @param  array<int|string, string>  $after
     * @return array<string, mixed>
     */
    private function change(string $field, ?array $before, array $after): array
    {
        return ['labelKey' => "submission.event.field.$field", 'old' => $before, 'new' => $after];
    }
}
