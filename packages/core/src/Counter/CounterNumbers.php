<?php

namespace Pkp\Core\Counter;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** Gets the rows of a report from the numbers of the months. */
final class CounterNumbers
{
    public const string TOTAL = 'total';

    /** The standard writes this for things without a year. */
    private const string YEAR_UNKNOWN = '0001';

    private const int WORKS_AT_A_TIME = 500;

    /**
     * Everything in one row.
     *
     * @return Collection<int, ReportRow>
     */
    public function together(ReportRequest $request, ReportRow $row = new ReportRow): Collection
    {
        foreach ($this->query($request, $request->type->metrics)->get() as $numbers) {
            $row->add(self::numbersOf($numbers, $request->type->metrics));
        }

        return collect([$row]);
    }

    /**
     * A row for each work that is published and that the client wants to have.
     *
     * @param  callable(Publication): string  $accessType  "OA_Gold" or "Controlled"
     * @param  list<string>  $with  relations of the version
     * @return LazyCollection<int, ReportRow>
     */
    public function byWork(ReportRequest $request, callable $accessType, array $with = [], ?int $submissionId = null): LazyCollection
    {
        return $this->inPortions($request, fn (Collection $ids) => $this->ofWorks($ids, $request, $accessType, $with), $submissionId);
    }

    /**
     * Some works at a time: thousands of them, each with its months, would not fit into memory.
     *
     * @param  callable(Collection<int, int>): Collection<int, ReportRow>  $rows  of the submissions with these ids
     * @return LazyCollection<int, ReportRow>
     */
    public function inPortions(ReportRequest $request, callable $rows, ?int $submissionId = null): LazyCollection
    {
        return LazyCollection::make(function () use ($request, $rows, $submissionId) {
            $ids = $this->ofPeriod($request)
                ->when($submissionId !== null, fn (Builder $query) => $query->where('submission_id', $submissionId))
                ->distinct()->orderBy('submission_id')->pluck('submission_id');

            foreach ($ids->chunk(self::WORKS_AT_A_TIME) as $some) {
                yield from $rows($some);
            }
        })->values();
    }

    /**
     * @param  Collection<int, int>  $ids  of submissions
     * @param  callable(Publication): string  $accessType  "OA_Gold" or "Controlled"
     * @param  list<string>  $with  relations of the version
     * @param  array<string, string>|null  $metrics  others than those of the report
     * @return Collection<int, ReportRow>
     */
    public function ofWorks(Collection $ids, ReportRequest $request, callable $accessType, array $with = [], ?array $metrics = null, ?string $sectionType = null): Collection
    {
        $metrics ??= $request->type->metrics;
        $works = $this->query($request, $metrics)->whereIn('submission_id', $ids)
            ->addSelect('submission_id')->groupBy('submission_id')->orderBy('submission_id')
            ->get()->groupBy('submission_id');
        $versions = $this->versions($ids, $with);
        $dates = $this->firstDates($ids);
        $rows = [];

        foreach ($works as $id => $months) {
            // One that is no longer published has no title that could be told.
            if (($publication = $versions->get($id)) === null) {
                continue;
            }

            $date = isset($dates[$id]) ? substr($dates[$id], 0, 10) : null;
            $row = new ReportRow($publication, $date, $date ? substr($date, 0, 4) : self::YEAR_UNKNOWN, $accessType($publication), $sectionType);

            if ($request->allowsYear($row->year) && $request->allows('Access_Type', $row->accessType)) {
                $months->each(fn (object $numbers) => $row->add(self::numbersOf($numbers, $metrics)));
                $rows[] = $row;
            }
        }

        return collect($rows);
    }

    /** @param array<string, string> $metrics */
    private function query(ReportRequest $request, array $metrics): Builder
    {
        $query = $this->ofPeriod($request)
            ->when($request->byMonth(), fn (Builder $query) => $query->addSelect('month')->groupBy('month')->orderBy('month'));

        foreach ($metrics as $name => $sql) {
            $query->selectRaw("$sql as ".strtolower($name));
        }

        return $query;
    }

    private function ofPeriod(ReportRequest $request): Builder
    {
        return DB::table($request->customer ? 'metrics_counter_submission_institution_monthly' : 'metrics_counter_submission_monthly')
            ->where('context_id', $request->platform->context->id)
            ->when($request->customer, fn (Builder $query) => $query->where('institution_id', $request->customer->id))
            ->whereBetween('month', [(int) $request->period->from->format('Ym'), (int) $request->period->to->format('Ym')]);
    }

    /**
     * @param  array<string, string>  $metrics
     * @return array<string, array<string, int>>
     */
    private static function numbersOf(object $row, array $metrics): array
    {
        return [(string) ($row->month ?? self::TOTAL) => array_map(fn (string $name) => (int) $row->{strtolower($name)}, array_combine(array_keys($metrics), array_keys($metrics)))];
    }

    /**
     * @param  Collection<int, int>  $ids
     * @param  list<string>  $with
     * @return Collection<int, Publication> by the id of the submission
     */
    private function versions(Collection $ids, array $with): Collection
    {
        return Publication::query()
            ->whereIn('publication_id', Submission::query()->whereIn('submission_id', $ids)->select('current_publication_id'))
            ->where('status', PublicationStatus::Published)
            ->with(['submission', ...$with])
            ->get()->keyBy('submission_id');
    }

    /**
     * @param  Collection<int, int>  $ids
     * @return array<int, string|null> when they came out for the first time
     */
    private function firstDates(Collection $ids): array
    {
        return Publication::query()->toBase()->whereIn('submission_id', $ids)->where('status', PublicationStatus::Published)
            ->groupBy('submission_id')->selectRaw('submission_id, min(date_published) as first')->pluck('first', 'submission_id')->all();
    }
}
