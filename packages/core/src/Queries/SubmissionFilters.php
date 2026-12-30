<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Extensions\Contracts\SubmissionFilter;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;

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
                ->whereHas('currentPublication', fn (Builder $publications) => $publications->whereIn(Section::keyName(), $ids)))
            ->when($filters['categoryIds'] ?? [], fn (Builder $query, array $ids) => $query
                ->whereHas('currentPublication.categories', fn (Builder $categories) => $categories->whereIn('categories.category_id', $ids)))
            ->when($filters['daysInactive'] ?? null, fn (Builder $query, int $days) => $query->where('date_last_activity', '<', now()->subDays($days)));

        app(FurtherFilters::class)->apply($query, $filters);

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
