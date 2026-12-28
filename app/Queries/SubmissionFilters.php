<?php

namespace App\Queries;

use App\Extensions\Contracts\SubmissionFilter;
use App\Extensions\Extensions;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;

/** What every list of submissions can be narrowed by. FiltersSubmissions checks the values. */
final readonly class SubmissionFilters
{
    /**
     * @param  Builder<Submission>  $query
     * @param  array{sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, daysInactive?: int|null, ...<string, mixed>}  $filters
     */
    public static function apply(Builder $query, array $filters): void
    {
        $query
            ->when($filters['sectionIds'] ?? [], fn (Builder $query, array $ids) => $query
                ->whereHas('currentPublication', fn (Builder $publications) => $publications->whereIn('section_id', $ids)))
            ->when($filters['issueIds'] ?? [], fn (Builder $query, array $ids) => $query
                ->whereHas('currentPublication', fn (Builder $publications) => $publications->whereIn('issue_id', $ids)))
            ->when($filters['categoryIds'] ?? [], fn (Builder $query, array $ids) => $query
                ->whereHas('currentPublication.categories', fn (Builder $categories) => $categories->whereIn('categories.category_id', $ids)))
            ->when($filters['daysInactive'] ?? null, fn (Builder $query, int $days) => $query->where('date_last_activity', '<', now()->subDays($days)));

        foreach (self::ofPlugins() as $name => $filter) {
            $query->when($filters[$name] ?? [], $filter->apply(...));
        }
    }

    /** @return array<string, SubmissionFilter> by their names in the API: "funding:funder" */
    public static function ofPlugins(): array
    {
        $extensions = app(Extensions::class);

        return collect($extensions->all(SubmissionFilter::class))
            ->keyBy(fn (SubmissionFilter $filter) => "{$extensions->pluginOf($filter)}:{$filter->name()}")
            ->all();
    }
}
