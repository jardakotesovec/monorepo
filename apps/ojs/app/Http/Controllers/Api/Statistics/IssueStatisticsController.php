<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Http\Requests\Statistics\IssueStatisticsRequest;
use App\Http\Resources\Statistics\IssueViewsResource;
use App\Models\IssueMetric;
use App\Queries\Statistics\IssueStatistics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Http\Controllers\Api\Statistics\StatisticsTable;
use Pkp\Core\Http\Controllers\Api\Statistics\Timeline;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** How often issues were seen, as their table of contents or as a file. */
final class IssueStatisticsController
{
    public function index(IssueStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        $statistics = $this->statistics($request, $journal);
        $period = $request->period($statistics->earliestDay());
        $issues = $statistics->ranking($period, $request->validated('sort') === 'views');

        if (Csv::isWanted($request)) {
            return StatisticsTable::download($request, $period, 'issues', [__('common.id'), __('editor.issues.issueIdentification'), __('stats.total'), __('stats.views'), __('stats.downloads')],
                $issues->lazy()->map(fn (IssueMetric $row) => [
                    $row->issue_id, $row->issue->identification(), (int) $row->getAttribute('total'), (int) $row->getAttribute('contents_views'), (int) $row->getAttribute('galley_views'),
                ]));
        }

        return IssueViewsResource::collection($issues->paginate($request->perPage()))->additional(['meta' => $period->toArray()]);
    }

    public function timeline(IssueStatisticsRequest $request, Journal $journal): JsonResponse|StreamedResponse
    {
        $statistics = $this->statistics($request, $journal);
        $period = $request->period($statistics->earliestDay());
        $ofGalleys = $request->validated('type') === 'galley';

        return Timeline::response($request, $period, $statistics->byDay($period, $ofGalleys), 'issues', $ofGalleys);
    }

    private function statistics(IssueStatisticsRequest $request, Journal $journal): IssueStatistics
    {
        return new IssueStatistics($journal, $request->validated('issueIds', []), $request->validated('search'));
    }
}
