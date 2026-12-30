<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Support\Csv;
use Pkp\Core\Usage\Period;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Answers with numbers by day or month. */
final class Timeline
{
    /** @param array<string, int> $numbers by day */
    public static function response(StatisticsRequest $request, Period $period, array $numbers, string $name, bool $ofFiles = false): JsonResponse|StreamedResponse
    {
        $timeline = $period->timeline($numbers, $request->byMonth());

        return Csv::isWanted($request)
            ? StatisticsTable::download($request, $period, "{$name}_timeline", [__('common.date'), __('stats.total')], array_map(array_values(...), $timeline), [
                [__('stats.timelineType'), $ofFiles ? __('stats.downloads') : __('stats.views')],
                [__('stats.timelineInterval'), $request->byMonth() ? __('common.month') : __('common.day')],
            ])
            : response()->json(['data' => $timeline, 'meta' => [...$period->toArray(), 'total' => array_sum(array_column($timeline, 'value'))]]);
    }
}
