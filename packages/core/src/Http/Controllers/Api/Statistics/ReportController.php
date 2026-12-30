<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Generator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Http\Requests\Statistics\DownloadReportRequest;
use Pkp\Core\Http\Resources\Statistics\ReportResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Reports\Reports;
use Pkp\Core\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Tables about the context to download. Plugins bring them. */
final readonly class ReportController
{
    public function __construct(private Reports $reports) {}

    /** Those that the user may have, with their options. */
    public function index(Request $request, Context $context): AnonymousResourceCollection
    {
        return ReportResource::collection($this->reports->for($request->user(), $context));
    }

    /** The file. The options are parameters of the address, so that a link is enough. */
    public function show(DownloadReportRequest $request, Context $context, Report $statisticsReport): StreamedResponse
    {
        $rows = (fn () => yield from $statisticsReport->rows($request->toReportRequest()))();
        // What goes wrong before the first line is still an error and not a file.
        $rows->current();

        return Csv::stream("{$statisticsReport->name()}-$context->path-".now()->format('Ymd'), $this->toTheEnd($rows));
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
