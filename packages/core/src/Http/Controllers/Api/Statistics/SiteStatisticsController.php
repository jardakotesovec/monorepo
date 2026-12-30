<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContextMetric;
use Pkp\Core\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Views of the home pages of all contexts, for administrators of the site. */
final class SiteStatisticsController
{
    public function __invoke(StatisticsRequest $request, ApplicationDefinition $application): JsonResponse|StreamedResponse
    {
        $period = $request->period(ContextMetric::query()->toBase()->min('date'));
        $views = ContextMetric::query()->during($period->from, $period->to)->toBase()->groupBy('context_id')->selectRaw('context_id, sum(metric) as views')->pluck('views', 'context_id');
        $rows = Context::query()->orderBy('seq')->orderBy(new Context()->getKeyName())->get()->map(fn (Context $context) => [
            'id' => $context->id,
            'path' => $context->path,
            'name' => $context->name->all(),
            'views' => (int) ($views[$context->id] ?? 0),
        ])->sortByDesc('views')->values();

        return Csv::isWanted($request)
            ? Csv::download($application->context()->table, [__('common.id'), __('context.path'), __('stats.total')], $rows->map(fn (array $row) => [$row['id'], $row['path'], $row['views']]))
            : response()->json(['data' => $rows, 'meta' => $period->toArray()]);
    }
}
