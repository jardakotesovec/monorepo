<?php

namespace Pkp\Core\Actions\Review;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** The reviewers that the authors propose, until they submit. */
final readonly class ChangeReviewerSuggestions
{
    use LocksSubmission;

    /** @param array<string, mixed> $attributes */
    public function add(Submission $submission, array $attributes, User $author): ReviewerSuggestion
    {
        return $this->change($submission, function () use ($submission, $attributes, $author) {
            $this->requireNewEmail($submission, $attributes['email']);

            return $submission->reviewerSuggestions()->create([...$attributes, 'suggesting_user_id' => $author->id])->refresh();
        });
    }

    /** @param array<string, mixed> $changes */
    public function update(Submission $submission, ReviewerSuggestion $suggestion, array $changes): void
    {
        $this->change($submission, function () use ($submission, $suggestion, $changes) {
            if (isset($changes['email'])) {
                $this->requireNewEmail($submission, $changes['email'], $suggestion);
            }

            $suggestion->patch($changes)->save();
        });
    }

    public function delete(Submission $submission, ReviewerSuggestion $suggestion): void
    {
        $this->change($submission, fn () => $suggestion->delete());
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    private function change(Submission $submission, Closure $change): mixed
    {
        return DB::transaction(function () use ($submission, $change) {
            $this->lock($submission);

            if (! $submission->isDraft()) {
                throw new StateConflict('already_submitted', __('user.authorization.submission.complete.reviewerSuggestionRestrict'));
            }

            if (! $submission->context->reviewer_suggestion_enabled) {
                throw new StateConflict('suggestions_disabled', __('submission.reviewerSuggestions.disabled'));
            }

            return $change();
        });
    }

    private function requireNewEmail(Submission $submission, string $email, ?ReviewerSuggestion $except = null): void
    {
        $isKnown = $submission->reviewerSuggestions()->when($except, fn ($query) => $query->whereKeyNot($except->id))->get()
            ->contains(fn (ReviewerSuggestion $other) => Str::lower($other->email) === Str::lower($email));

        if ($isKnown) {
            throw ValidationException::withMessages(['email' => __('submission.reviewerSuggestions.alreadySuggested')]);
        }
    }
}
