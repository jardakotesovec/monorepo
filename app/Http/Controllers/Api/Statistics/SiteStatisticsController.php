<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Http\Requests\Statistics\StatisticsRequest;
use App\Models\Journal;
use App\Models\JournalMetric;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Views of the home pages of all journals, for administrators of the site. */
final class SiteStatisticsController
{
    public function __invoke(StatisticsRequest $request): JsonResponse|StreamedResponse
    {
        $period = $request->period(JournalMetric::query()->toBase()->min('date'));
        $views = JournalMetric::query()->during($period->from, $period->to)->toBase()->groupBy('context_id')->selectRaw('context_id, sum(metric) as views')->pluck('views', 'context_id');
        $rows = Journal::query()->orderBy('seq')->orderBy('journal_id')->get()->map(fn (Journal $journal) => [
            'id' => $journal->id,
            'path' => $journal->path,
            'name' => $journal->name->all(),
            'views' => (int) ($views[$journal->id] ?? 0),
        ])->sortByDesc('views')->values();

        return Csv::isWanted($request)
            ? Csv::download('journals', [__('common.id'), __('journal.path'), __('stats.total')], $rows->map(fn (array $row) => [$row['id'], $row['path'], $row['views']]))
            : response()->json(['data' => $rows, 'meta' => $period->toArray()]);
    }
}
