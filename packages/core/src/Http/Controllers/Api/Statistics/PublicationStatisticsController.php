<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Http\Requests\Statistics\PublicationStatisticsRequest;
use Pkp\Core\Http\Resources\Statistics\FileViewsResource;
use Pkp\Core\Http\Resources\Statistics\PlaceViewsResource;
use Pkp\Core\Http\Resources\Statistics\PublicationViewsResource;
use Pkp\Core\Localization\CountryNames;
use Pkp\Core\Localization\RegionNames;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\SubmissionGeoMetric;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Queries\Statistics\PublicationStatistics;
use Pkp\Core\Support\Csv;
use Pkp\Core\Support\Html;
use Pkp\Core\Usage\GeoDatabase;
use Pkp\Core\Usage\Period;
use Pkp\Core\Usage\UsageTables;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** How often published works were read. All answers tell the period they are about; `Accept: text/csv` gives a table of everything. */
final class PublicationStatisticsController
{
    public function index(PublicationStatisticsRequest $request, Context $context, UsageTables $tables): AnonymousResourceCollection|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $context);
        $leastFirst = $request->validated('sort') === 'views';

        if (Csv::isWanted($request)) {
            $hasJats = $tables->hasJats();

            return StatisticsTable::download($request, $period, 'submissions', [
                __('common.id'), __('common.title'), __('submission.authors'), __('publication.datePublished'),
                __('stats.total'), __('submission.abstractViews'), __('stats.fileViews'), __('stats.pdf'), __('stats.html'), __('common.other'), ...$hasJats ? [__('stats.jats')] : [],
            ], $statistics->ranking($period, $leastFirst)->lazy()->map(function (SubmissionMetric $row) use ($hasJats) {
                $views = PublicationViewsResource::views($row);
                $publication = $row->submission->currentPublication;

                return [
                    $row->submission_id, Html::text($publication->fullTitle()), $publication->authorsShort(), $publication->date_published?->toDateString(),
                    $views['total'], $views['abstract'], $views['files'], $views['pdf'], $views['html'], $views['other'], ...$hasJats ? [$views['jats']] : [],
                ];
            }));
        }

        return PublicationViewsResource::collection($statistics->paginate($period, $request->perPage(), $leastFirst))
            // How exactly places are recorded, which is what can be asked for: country, region or city.
            ->additional(['meta' => [...$period->toArray(), 'places' => [null, 'country', 'region', 'city'][GeoDatabase::levelOf($context)]]]);
    }

    public function timeline(PublicationStatisticsRequest $request, Context $context): JsonResponse|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $context);

        return Timeline::response($request, $period, $statistics->byDay($period, $request->type()), 'submissions', $request->type() === WorkView::File);
    }

    public function files(PublicationStatisticsRequest $request, Context $context): AnonymousResourceCollection|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $context);

        if (Csv::isWanted($request)) {
            return StatisticsTable::download($request, $period, 'files', [
                __('common.publication').' '.__('common.id'), __('submission.title'), __('common.file').' '.__('common.id'), __('common.fileName'), __('common.type'), __('stats.fileViews'),
            ], $statistics->files($period)->lazy()->map(fn (SubmissionMetric $row) => [
                $row->submission_id, Html::text($row->submission->currentPublication->fullTitle()),
                $row->submission_file_id, (string) $row->file->name->best(), FileViewsResource::isPrimary($row) ? __('stats.file.type.primaryFile') : __('stats.file.type.suppFile'),
                (int) $row->getAttribute('total'),
            ]));
        }

        return FileViewsResource::collection($statistics->files($period)->paginate($request->perPage()))->additional(['meta' => $period->toArray()]);
    }

    public function countries(PublicationStatisticsRequest $request, Context $context): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $context, 'country');
    }

    public function regions(PublicationStatisticsRequest $request, Context $context): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $context, 'region');
    }

    public function cities(PublicationStatisticsRequest $request, Context $context): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $context, 'city');
    }

    /** @param 'country'|'region'|'city' $level */
    private function places(PublicationStatisticsRequest $request, Context $context, string $level): AnonymousResourceCollection|StreamedResponse
    {
        abort_if(GeoDatabase::levelOf($context) < ['country' => 1, 'region' => 2, 'city' => 3][$level], 404);

        [$statistics, $period] = $this->prepare($request, $context);
        $period = $period->wholeMonths();

        if (Csv::isWanted($request)) {
            $countries = CountryNames::all();
            // As exact as the context records them. A reader's country can be known without the rest.
            $columns = array_slice(['city', 'region', 'country'], ['city' => 0, 'region' => 1, 'country' => 2][$level]);
            $headers = ['city' => __('stats.city'), 'region' => __('stats.region'), 'country' => __('common.country')];

            return StatisticsTable::download($request, $period, ['country' => 'countries', 'region' => 'regions', 'city' => 'cities'][$level],
                [...array_map(fn (string $column) => $headers[$column], $columns), __('stats.total'), __('stats.unique')],
                $statistics->places($period, $level)->get()->map(function (SubmissionGeoMetric $row) use ($countries, $columns) {
                    $names = [
                        'city' => $row->city ?: __('stats.unknown'),
                        'region' => $row->region ? RegionNames::of($row->country, $row->region) : __('stats.unknown'),
                        'country' => $countries[$row->country] ?? $row->country,
                    ];

                    return [...array_map(fn (string $column) => $names[$column], $columns), (int) $row->getAttribute('total'), (int) $row->getAttribute('unique_total')];
                }));
        }

        return PlaceViewsResource::collection($statistics->places($period, $level)->paginate($request->perPage()))->additional(['meta' => $period->toArray()]);
    }

    /** @return array{PublicationStatistics, Period} */
    private function prepare(PublicationStatisticsRequest $request, Context $context): array
    {
        $statistics = new PublicationStatistics($context, $request->user(), $request->filters());

        return [$statistics, $request->period($statistics->earliestDay())];
    }
}
