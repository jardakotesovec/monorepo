<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Support\Csv;
use Pkp\Core\Usage\Period;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Statistics for a spreadsheet program. */
final class StatisticsTable
{
    /**
     * What was asked for stands above the table, so that a file still tells later what it is about.
     *
     * @param  string  $report  for the name of the file, e.g. stats_files_2026-09-27T11-39_13
     * @param  list<string>  $columns
     * @param  iterable<list<mixed>>  $rows
     * @param  list<array{string, string}>  $more  other things that were asked for
     */
    public static function download(StatisticsRequest $request, Period $period, string $report, array $columns, iterable $rows, array $more = []): StreamedResponse
    {
        $dates = ['startDate' => $period->from->toDateString(), 'endDate' => $period->to->toDateString()];

        return Csv::stream("stats_{$report}_".now()->utc()->format('Y-m-d\TH-i_s'), (function () use ($request, $dates, $columns, $rows, $more) {
            yield [__('stats.dateRange'), __('stats.downloadReport.betweenDates', $dates)];
            yield from $request->description();
            yield from $more;
            yield [];
            yield $columns;
            yield from $rows;
        })());
    }
}
