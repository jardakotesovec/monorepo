<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Enums\UsageType;
use App\Http\Requests\Statistics\PublicationStatisticsRequest;
use App\Http\Resources\Statistics\ArticleViewsResource;
use App\Http\Resources\Statistics\FileViewsResource;
use App\Http\Resources\Statistics\PlaceViewsResource;
use App\Localization\CountryNames;
use App\Localization\RegionNames;
use App\Models\Journal;
use App\Models\SubmissionGeoMetric;
use App\Models\SubmissionMetric;
use App\Queries\Statistics\PublicationStatistics;
use App\Support\Csv;
use App\Support\Html;
use App\Usage\GeoDatabase;
use App\Usage\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** How often articles were read. All answers tell the period they are about; `Accept: text/csv` gives a table of everything. */
final class PublicationStatisticsController
{
    public function index(PublicationStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $journal);
        $leastFirst = $request->validated('sort') === 'views';

        if (Csv::isWanted($request)) {
            return StatisticsTable::download($request, $period, 'submissions', [
                __('common.id'), __('common.title'), __('submission.authors'), __('publication.datePublished'),
                __('stats.total'), __('submission.abstractViews'), __('stats.fileViews'), __('stats.pdf'), __('stats.html'), __('common.other'), __('stats.jats'),
            ], $statistics->ranking($period, $leastFirst)->lazy()->map(function (SubmissionMetric $row) {
                $views = ArticleViewsResource::views($row);
                $publication = $row->submission->currentPublication;

                return [
                    $row->submission_id, Html::text($publication->fullTitle()), $publication->authorsShort(), $publication->date_published?->toDateString(),
                    $views['total'], $views['abstract'], $views['galleys'], $views['pdf'], $views['html'], $views['other'], $views['jats'],
                ];
            }));
        }

        return ArticleViewsResource::collection($statistics->paginate($period, $request->perPage(), $leastFirst))
            // How exactly places are recorded, which is what can be asked for: country, region or city.
            ->additional(['meta' => [...$period->toArray(), 'places' => [null, 'country', 'region', 'city'][GeoDatabase::levelOf($journal)]]]);
    }

    public function timeline(PublicationStatisticsRequest $request, Journal $journal): JsonResponse|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $journal);

        return Timeline::response($request, $period, $statistics->byDay($period, $request->type()), 'submissions', $request->type() === UsageType::Galley);
    }

    public function files(PublicationStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        [$statistics, $period] = $this->prepare($request, $journal);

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

    public function countries(PublicationStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $journal, 'country');
    }

    public function regions(PublicationStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $journal, 'region');
    }

    public function cities(PublicationStatisticsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        return $this->places($request, $journal, 'city');
    }

    /** @param 'country'|'region'|'city' $level */
    private function places(PublicationStatisticsRequest $request, Journal $journal, string $level): AnonymousResourceCollection|StreamedResponse
    {
        abort_if(GeoDatabase::levelOf($journal) < ['country' => 1, 'region' => 2, 'city' => 3][$level], 404);

        [$statistics, $period] = $this->prepare($request, $journal);
        $period = $period->wholeMonths();

        if (Csv::isWanted($request)) {
            $countries = CountryNames::all();
            // As exact as the journal records them. A reader's country can be known without the rest.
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
    private function prepare(PublicationStatisticsRequest $request, Journal $journal): array
    {
        $statistics = new PublicationStatistics($journal, $request->user(), $request->filters());

        return [$statistics, $request->period($statistics->earliestDay())];
    }
}
