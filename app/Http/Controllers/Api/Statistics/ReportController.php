<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Extensions\Contracts\Report;
use App\Http\Requests\Statistics\DownloadReportRequest;
use App\Http\Resources\Statistics\ReportResource;
use App\Models\Journal;
use App\Reports\Reports;
use App\Support\Csv;
use Generator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Tables about the journal to download. Plugins bring them. */
final readonly class ReportController
{
    public function __construct(private Reports $reports) {}

    /** Those that the user may have, with their options. */
    public function index(Request $request, Journal $journal): AnonymousResourceCollection
    {
        return ReportResource::collection($this->reports->for($request->user(), $journal));
    }

    /** The file. The options are parameters of the address, so that a link is enough. */
    public function show(DownloadReportRequest $request, Journal $journal, Report $statisticsReport): StreamedResponse
    {
        $rows = (fn () => yield from $statisticsReport->rows($request->toReportRequest()))();
        // What goes wrong before the first line is still an error and not a file.
        $rows->current();

        return Csv::stream("{$statisticsReport->name()}-$journal->path-".now()->format('Ymd'), $this->toTheEnd($rows));
    }

    /**
     * The browser has a part of the file already when something goes wrong
     * later. Without a word it would look like all of it.
     *
     * @param  Generator<list<mixed>>  $rows
     * @return Generator<list<mixed>>
     */
    private function toTheEnd(Generator $rows): Generator
    {
        set_time_limit(0);

        try {
            yield from $rows;
        } catch (Throwable $exception) {
            report($exception);
            yield [__('manager.statistics.reports.incomplete')];
        }
    }
}
