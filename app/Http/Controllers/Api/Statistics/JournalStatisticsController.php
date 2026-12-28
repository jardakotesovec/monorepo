<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Counter\Platform;
use App\Counter\ReportType;
use App\Enums\Role;
use App\Http\Requests\Statistics\EditorialStatisticsRequest;
use App\Http\Requests\Statistics\StatisticsRequest;
use App\Http\Requests\Statistics\UserStatisticsRequest;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\JournalMetric;
use App\Queries\Statistics\EditorialReport;
use App\Queries\Statistics\EditorialStatistics;
use App\Queries\Statistics\UserStatistics;
use App\Support\Csv;
use App\Usage\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Views of the journal's home page, the work of its editors and its people. */
final class JournalStatisticsController
{
    public function views(StatisticsRequest $request, Journal $journal): JsonResponse|StreamedResponse
    {
        [$views, $period] = $this->ofHomePage($request, $journal);
        $total = (int) $views->sum('metric');

        return Csv::isWanted($request)
            ? StatisticsTable::download($request, $period, 'context', [__('common.id'), __('common.title'), __('stats.total')], [[$journal->id, (string) $journal->name, $total]])
            : response()->json(['data' => ['views' => $total], 'meta' => $period->toArray()]);
    }

    public function timeline(StatisticsRequest $request, Journal $journal): JsonResponse|StreamedResponse
    {
        [$views, $period] = $this->ofHomePage($request, $journal);
        $byDay = $views->toBase()->groupBy('date')->selectRaw('date, sum(metric) as views')->pluck('views', 'date')
            ->mapWithKeys(fn (int|string $views, string $date) => [substr($date, 0, 10) => (int) $views])->all();

        return Timeline::response($request, $period, $byDay, 'context');
    }

    /** @return array{Builder<JournalMetric>, Period} */
    private function ofHomePage(StatisticsRequest $request, Journal $journal): array
    {
        $views = JournalMetric::query()->where('context_id', $journal->id);
        $period = $request->period($views->clone()->toBase()->min('date'));

        return [$views->during($period->from, $period->to), $period];
    }

    /**
     * With a period, `inPeriod` tells the numbers of it next to those of all time. The sections are for the rows only:
     * `activeByStage` is about the whole journal.
     */
    public function editorial(EditorialStatisticsRequest $request, Journal $journal): JsonResponse|StreamedResponse
    {
        $statistics = new EditorialStatistics($journal, $request->validated('sectionIds', []));
        $period = $request->periodIfAny();
        $report = new EditorialReport($statistics, $period);

        if (Csv::isWanted($request)) {
            return Csv::stream('editorial-report', $report->table($period
                ? __('stats.downloadReport.betweenDates', ['startDate' => $period->from->toDateString(), 'endDate' => $period->to->toDateString()])
                : __('stats.dateRange.allDates')));
        }

        return response()->json([
            'data' => [
                'rows' => $report->rows(),
                'activeByStage' => array_map(fn (array $row) => ['stage' => Str::camel($row['stage']->name), /** @var int */ 'count' => $row['count']], new EditorialStatistics($journal)->activeByStage()),
            ],
            'meta' => $period?->toArray() ?? ['startDate' => null, 'endDate' => null],
        ]);
    }

    /** What can be asked for at the addresses of COUNTER_SUSHI, for a form. */
    public function counter(Journal $journal): JsonResponse
    {
        [$firstDay, $lastDay] = [new Platform($journal)->firstDay(), Platform::lastDay()];

        return response()->json(['data' => [
            // Null if no month is over yet since the first article came out.
            'startDate' => $firstDay?->isBefore($lastDay) ? $firstDay->toDateString() : null,
            'endDate' => $lastDay->toDateString(),
            'reports' => array_map(fn (ReportType $type) => [
                'name' => $type->value,
                'id' => $type->id(),
                'title' => $type->title(),
                'description' => $type->description(),
                // The parameters of the standard and their possible values, null for any.
                'filters' => (object) $type->filters(),
                'attributes' => (object) $type->attributes(),
            ], ReportType::cases()),
            'institutions' => $journal->institutions()->get()
                ->map(fn (Institution $institution) => ['id' => $institution->id, 'name' => (string) $institution->name])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]]);
    }

    public function users(UserStatisticsRequest $request, Journal $journal, UserStatistics $statistics): JsonResponse
    {
        $counts = $statistics->count($journal, $request->validated('registeredFrom'), $request->validated('registeredUntil'), $request->boolean('isDisabled'));

        return response()->json(['data' => [
            'total' => $counts['total'],
            'roles' => array_map(
                fn (int $role, int $count) => ['role' => Str::camel(Role::from($role)->name), 'count' => $count],
                array_keys($counts['roles']),
                $counts['roles'],
            ),
        ]]);
    }
}
