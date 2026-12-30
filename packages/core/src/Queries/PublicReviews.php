<?php

namespace Pkp\Core\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\AuthorResponseRules;
use Pkp\Core\Review\CitableReviews;
use Pkp\Core\Review\PublicReviewRecord;
use Pkp\Core\Review\PublicReviewRound;

/**
 * The open peer review of a work: reviews that the editors made public, of
 * versions that are published.
 */
final class PublicReviews
{
    /** The tab and the block both ask, and get the same answer. */
    public function of(WorkPage $work): PublicReviewRecord
    {
        return once(fn () => $this->load($work->versions->keyBy('publication_id')));
    }

    /** Whether there is something to know: reviews, or that the context waits for those that it will publish. */
    public function areShown(WorkPage $work): bool
    {
        $record = $this->of($work);

        return $record->rounds->isNotEmpty() || ($record->hasBegun && $work->submission->context->default_review_public_visibility);
    }

    public function ofSubmission(Submission $submission): PublicReviewRecord
    {
        return $this->load($submission->publications()->where('status', PublicationStatus::Published)->with('submission.context')->get()->keyBy('publication_id'));
    }

    /** @param Collection<int, Publication> $versions by id, with the submission and its context */
    private function load(Collection $versions): PublicReviewRecord
    {
        $rounds = ReviewRound::query()
            ->whereIn('publication_id', $versions->keys())
            ->with([
                'reviewAssignments' => fn ($reviews) => $reviews->active()
                    ->whereNotNull('date_confirmed')
                    ->where('is_review_publicly_visible', 1)
                    ->orderBy('review_id'),
                'authorResponse.contributors',
            ])
            ->withExists(['reviewAssignments as has_private_reviews' => AuthorResponseRules::onlyPrivate(...)])
            ->orderBy('review_round_id')
            ->get();

        $listed = $rounds->flatMap->reviewAssignments->filter(CitableReviews::includes(...));
        (new ReviewAssignment)->newCollection($listed->all())->load([
            'reviewer', 'recommendation', 'doi', 'formResponses.element', 'comments' => fn ($comments) => $comments->forAuthor()->orderBy('comment_id'),
        ]);

        [$isComplete, $completionDate] = $this->state($versions, $rounds);

        return new PublicReviewRecord($this->publicRounds($versions, $rounds), $rounds->isNotEmpty(), $isComplete, $completionDate);
    }

    /**
     * @param  Collection<int, Publication>  $versions
     * @param  Collection<int, ReviewRound>  $rounds
     * @return Collection<int, PublicReviewRound>
     */
    private function publicRounds(Collection $versions, Collection $rounds): Collection
    {
        return $rounds->toBase()
            ->map(fn (ReviewRound $round) => [$round, $round->reviewAssignments->filter(CitableReviews::includes(...))->values()])
            ->filter(fn (array $entry) => $entry[1]->isNotEmpty())
            ->values()
            ->map(fn (array $entry, int $index) => new PublicReviewRound(
                $index + 1,
                $versions[$entry[0]->publication_id],
                $entry[1],
                // It speaks of all reviews, also of those that are not public.
                $entry[0]->authorResponse?->isConfirmed() && ! $entry[0]->getAttribute('has_private_reviews') ? $entry[0]->authorResponse : null,
            ));
    }

    /**
     * A version of record ends the review. Before it all rounds have to be
     * through, each with all of its reviews or with as many as the context wants.
     *
     * If the work was public while it was under review, what happened to the
     * version of record afterwards says nothing about that review, and a round
     * without a review yet is still open.
     *
     * @param  Collection<int, Publication>  $versions
     * @param  Collection<int, ReviewRound>  $rounds
     * @return array{bool, CarbonImmutable|null}
     */
    private function state(Collection $versions, Collection $rounds): array
    {
        $isStage = fn (VersionStage $stage) => fn (Publication $version) => $version->version_stage === $stage;
        $wasPublicBefore = $versions->contains($isStage(VersionStage::UnderReview));
        $finals = $versions->filter($isStage(VersionStage::VersionOfRecord));

        $counted = $rounds->reject(fn (ReviewRound $round) => $wasPublicBefore && $finals->has($round->publication_id));
        $begun = $counted->filter(fn (ReviewRound $round) => $round->reviewAssignments->isNotEmpty());

        if ($begun->isEmpty()) {
            return [false, null];
        }

        $enough = $versions->first()->submission->context->num_reviews_per_submission;
        $isThrough = function (ReviewRound $round) use ($enough) {
            $confirmed = $round->reviewAssignments->filter(CitableReviews::includes(...))->count();

            return $confirmed > 0 && ($confirmed === $round->reviewAssignments->count() || ($enough > 0 && $confirmed >= $enough));
        };

        $expected = $counted->filter(fn (ReviewRound $round) => $round->reviewAssignments->isNotEmpty()
            || $versions[$round->publication_id]->version_stage === VersionStage::UnderReview);

        if ($finals->isEmpty() && ! $expected->every($isThrough)) {
            return [false, null];
        }

        $last = $begun->flatMap->reviewAssignments->filter(CitableReviews::includes(...))->max('date_completed');

        // Reviewers who never answered have completed nothing.
        return $last ? [true, CarbonImmutable::instance($last)] : [false, null];
    }
}
