<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\OwnReviewView;
use Pkp\Core\Http\Resources\Review\OwnReviewResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Search\SubmissionFinder;

/** The reviews that somebody was asked to write for a context. */
final readonly class OwnReviews
{
    public function __construct(private User $reviewer, private Context $context) {}

    /**
     * Newest first, if $sort does not say otherwise. The search looks at the number and the title only: that
     * the name of an author finds something would tell who wrote it.
     *
     * @param  OwnReviewView|null  $view  null for all
     * @param  array{sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, daysInactive?: int|null, ...<string, mixed>}  $filters  see SubmissionFilters
     * @param  'submissionId'|'-submissionId'|null  $sort
     * @return LengthAwarePaginator<int, ReviewAssignment>
     */
    public function paginate(?OwnReviewView $view, ?string $search, array $filters, int $perPage, ?string $sort = null, ?int $submissionId = null): LengthAwarePaginator
    {
        $query = $this->query();
        $view?->filter($query);

        if (filled($search)) {
            $query->whereHas('submission', fn (Builder $submissions) => new SubmissionFinder()->matchingTitle($submissions, $this->context, $search));
        }

        if (array_filter($filters)) {
            $query->whereHas('submission', fn (Builder $submissions) => SubmissionFilters::apply($submissions, $filters));
        }

        return $query
            ->with(['submission.currentPublication', 'reviewRound.publication'])
            ->when($submissionId, fn (Builder $query) => $query->where('submission_id', $submissionId))
            ->when($sort, fn (Builder $query) => $query->orderBy('submission_id', $sort === 'submissionId' ? 'asc' : 'desc'))
            ->orderByDesc('date_assigned')
            ->orderByDesc('review_id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> by view, e.g. for the menu */
    public function counts(): array
    {
        $counts = [];

        foreach (OwnReviewView::cases() as $view) {
            $query = $this->query();
            $view->filter($query);
            $counts[$view->value] = $query->count();
        }

        return $counts;
    }

    public function find(int $id): ?ReviewAssignment
    {
        return $this->query()->find($id);
    }

    /** With everything that OwnReviewResource shows, also what the same person did in the rounds before. */
    public static function describe(ReviewAssignment $review): ReviewAssignment
    {
        $review->load(OwnReviewResource::relations());
        $review->files->concat($review->attachments)->each->setRelation('submission', $review->submission);
        $previous = $review->submission->reviewAssignments()
            ->where('cancelled', 0)
            ->where('reviewer_id', $review->reviewer_id)
            ->where('round', '<', $review->round)
            ->orderBy('round')
            ->orderBy('review_id')
            ->get()
            ->map(fn (ReviewAssignment $other) => [
                'id' => $other->id,
                'round' => $other->round,
                'declinedAt' => $other->declined ? $other->date_confirmed?->toIso8601String() : null,
                // Null for somebody who declined, or has not finished.
                'submittedAt' => $other->declined ? null : $other->date_completed?->toIso8601String(),
            ]);

        return $review->setAttribute('previous_reviews', $previous->all());
    }

    /** @return Builder<ReviewAssignment> */
    private function query(): Builder
    {
        return ReviewAssignment::query()
            ->where('reviewer_id', $this->reviewer->id)
            ->where('cancelled', 0)
            ->whereHas('submission', fn (Builder $submissions) => $submissions->where('context_id', $this->context->id));
    }
}
