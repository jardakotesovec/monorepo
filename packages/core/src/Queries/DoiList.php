<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\DoiFilter;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Search\SubmissionFinder;

/** Submissions that have DOIs or can get them. */
final readonly class DoiList
{
    /** @param array<string, mixed> $further filters of the application, see FurtherFilters */
    public function __construct(
        private DoiSettings $settings,
        private ?DoiFilter $filter = null,
        private ?string $search = null,
        private array $further = [],
    ) {}

    /** @return LengthAwarePaginator<int, Submission> */
    public function submissions(User $user, int $perPage): LengthAwarePaginator
    {
        $query = ($this->filter === DoiFilter::NotAccepted ? $this->notAccepted() : $this->accepted())
            ->when($this->filter !== null && $this->filter !== DoiFilter::NotAccepted, fn (Builder $query) => $this->filter($query));
        app(FurtherFilters::class)->apply($query, $this->further);

        return new SubmissionFinder()->matching($query, $this->settings->context, $user, $this->search)
            ->with([...DoiInventory::relations(), 'currentPublication.contributors'])
            ->orderByDesc('submission_id')
            ->paginate($perPage);
    }

    /**
     * What the agency has to be told about.
     *
     * @return Builder<Submission>
     */
    public function submissionsToDeposit(): Builder
    {
        return $this->withDoi($this->accepted(), DoiStatus::depositable(), publishedOnly: true);
    }

    /**
     * The same of what belongs to no submission.
     *
     * @param  Builder<covariant Model>  $items  see DoiSettings::typesBesideWorks()
     * @return Builder<covariant Model>
     */
    public static function itemsToDeposit(Builder $items): Builder
    {
        return $items->where('published', true)
            ->whereHas('doi', fn (Builder $doi) => $doi->whereIn('status', DoiStatus::depositable()));
    }

    /** @return Builder<Submission> or with a DOI already */
    private function accepted(): Builder
    {
        return $this->submitted()
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [SubmissionStatus::Published, SubmissionStatus::Scheduled])
                ->orWhere(fn (Builder $query) => $query
                    ->whereIn('stage_id', [WorkflowStage::Copyediting, WorkflowStage::Production, WorkflowStage::Done])
                    ->where('status', SubmissionStatus::Queued))
                ->orWhereHas('publications', fn (Builder $publications) => $publications->whereNotNull('doi_id')));
    }

    /** @return Builder<Submission> for contexts that give out DOIs early, by hand */
    private function notAccepted(): Builder
    {
        return $this->submitted()
            ->whereIn('stage_id', [WorkflowStage::Submission, WorkflowStage::InternalReview, WorkflowStage::Review])
            ->where('status', SubmissionStatus::Queued)
            ->whereDoesntHave('publications', fn (Builder $publications) => $publications->whereNotNull('doi_id'));
    }

    /** @return Builder<Submission> none if nothing of a submission gets a DOI */
    private function submitted(): Builder
    {
        return Submission::query()
            ->where('context_id', $this->settings->context->id)
            ->where('submission_progress', '')
            ->when(array_filter($this->settings->types) === [], fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    /** @param Builder<Submission> $query */
    private function filter(Builder $query): void
    {
        match (true) {
            $this->filter === DoiFilter::NeedsDoi => $this->withoutDoi($query),
            $this->filter === DoiFilter::HasDoi => $this->withDoi($query, DoiStatus::cases()),
            $this->filter === DoiFilter::Published => $query->where('status', SubmissionStatus::Published),
            $this->filter === DoiFilter::Unpublished => $query->whereNot('status', SubmissionStatus::Published),
            default => $this->withDoi($query, [$this->filter->status()], $this->filter === DoiFilter::Unregistered),
        };
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  list<DoiStatus>  $statuses
     * @return Builder<Submission>
     */
    private function withDoi(Builder $query, array $statuses, bool $publishedOnly = false): Builder
    {
        $hasStatus = fn (Builder $items) => $items->whereHas('doi', fn (Builder $doi) => $doi->whereIn('status', $statuses));
        $isPublic = fn (Builder $versions) => $versions->when($publishedOnly, fn (Builder $query) => $query->where('publications.status', PublicationStatus::Published));

        return $this->whereAnything($query, $hasStatus, $isPublic);
    }

    /** @param Builder<Submission> $query */
    private function withoutDoi(Builder $query): void
    {
        $this->whereAnything(
            $query,
            fn (Builder $items) => $items->whereNull('doi_id'),
            // Older versions that were never published need none.
            fn (Builder $versions) => $versions->where(fn (Builder $query) => $query
                ->where('publications.status', PublicationStatus::Published)
                ->orWhereColumn('publications.publication_id', 'submissions.current_publication_id')),
        );
    }

    /**
     * Submissions that have something with a DOI of their own for which this is true: a version, a part of one, a review.
     *
     * @param  Builder<Submission>  $query
     * @param  callable(Builder<covariant Model>): mixed  $isTrue
     * @param  callable(Builder<covariant Model>): mixed  $isCounted  for versions
     * @return Builder<Submission>
     */
    private function whereAnything(Builder $query, callable $isTrue, callable $isCounted): Builder
    {
        return $query->where(function (Builder $query) use ($isTrue, $isCounted) {
            foreach (array_filter($this->settings->types) as $relation) {
                [$start, $rest] = [...explode('.', $relation, 2), null];
                $query->orWhereHas($start, function (Builder $items) use ($start, $rest, $isTrue, $isCounted) {
                    $start === 'publications' && $isCounted($items);
                    $rest === null ? $isTrue($items) : $items->whereHas($rest, fn (Builder $parts) => $isTrue($parts));
                });
            }
        });
    }
}
