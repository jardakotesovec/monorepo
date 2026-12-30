<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\Platform;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Requests\Statistics\EditorialStatisticsRequest;
use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Http\Requests\Statistics\UserStatisticsRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContextMetric;
use Pkp\Core\Models\Institution;
use Pkp\Core\Queries\Statistics\EditorialReport;
use Pkp\Core\Queries\Statistics\EditorialStatistics;
use Pkp\Core\Queries\Statistics\UserStatistics;
use Pkp\Core\Support\Csv;
use Pkp\Core\Usage\Period;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Views of the context's home page, the work of its editors and its people. */
final class ContextStatisticsController
{
    public function views(StatisticsRequest $request, Context $context): JsonResponse|StreamedResponse
    {
        [$views, $period] = $this->ofHomePage($request, $context);
        $total = (int) $views->sum('metric');

        return Csv::isWanted($request)
            ? StatisticsTable::download($request, $period, 'context', [__('common.id'), __('common.title'), __('stats.total')], [[$context->id, (string) $context->name, $total]])
            : response()->json(['data' => ['views' => $total], 'meta' => $period->toArray()]);
    }

    public function timeline(StatisticsRequest $request, Context $context): JsonResponse|StreamedResponse
    {
        [$views, $period] = $this->ofHomePage($request, $context);
        $byDay = $views->toBase()->groupBy('date')->selectRaw('date, sum(metric) as views')->pluck('views', 'date')
            ->mapWithKeys(fn (int|string $views, string $date) => [substr($date, 0, 10) => (int) $views])->all();

        return Timeline::response($request, $period, $byDay, 'context');
    }

    /** @return array{Builder<ContextMetric>, Period} */
    private function ofHomePage(StatisticsRequest $request, Context $context): array
    {
        $views = ContextMetric::query()->where('context_id', $context->id);
        $period = $request->period($views->clone()->toBase()->min('date'));

        return [$views->during($period->from, $period->to), $period];
    }

    /**
     * With a period, `inPeriod` tells the numbers of it next to those of all time. The sections are for the rows only:
     * `activeByStage` is about the whole context.
     */
    public function editorial(EditorialStatisticsRequest $request, Context $context): JsonResponse|StreamedResponse
    {
        $statistics = new EditorialStatistics($context, $request->validated('sectionIds', []));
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
                'activeByStage' => array_map(fn (array $row) => ['stage' => Str::camel($row['stage']->name), /** @var int */ 'count' => $row['count']], new EditorialStatistics($context)->activeByStage()),
            ],
            'meta' => $period?->toArray() ?? ['startDate' => null, 'endDate' => null],
        ]);
    }

    /** What can be asked for at the addresses of COUNTER_SUSHI, for a form. */
    public function counter(Context $context, CounterReports $reports): JsonResponse
    {
        [$firstDay, $lastDay] = [new Platform($context)->firstDay(), Platform::lastDay()];

        return response()->json(['data' => [
            // Null if no month is over yet since the first work came out.
            'startDate' => $firstDay?->isBefore($lastDay) ? $firstDay->toDateString() : null,
            'endDate' => $lastDay->toDateString(),
            'reports' => array_map(fn (ReportType $type) => [
                'name' => $type->name,
                'id' => $type->id(),
                'title' => $type->title,
                'description' => $type->description(),
                // The parameters of the standard and their possible values, null for any.
                'filters' => (object) $type->filters,
                'attributes' => (object) $type->attributes,
            ], $reports->all()),
            'institutions' => $context->institutions()->get()
                ->map(fn (Institution $institution) => ['id' => $institution->id, 'name' => (string) $institution->name])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]]);
    }

    public function users(UserStatisticsRequest $request, Context $context, UserStatistics $statistics): JsonResponse
    {
        $counts = $statistics->count($context, $request->validated('registeredFrom'), $request->validated('registeredUntil'), $request->boolean('isDisabled'));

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
