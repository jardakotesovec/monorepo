<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteSeries;
use App\Actions\SaveSeries;
use App\Http\Requests\SaveSeriesRequest;
use App\Http\Resources\SeriesResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Section as Series;

/** The series of the press, which the core calls sections. */
final class SeriesController
{
    /** In the order of the press. Those that are closed for submissions are listed for editors only. */
    public function index(Request $request, Press $press): AnonymousResourceCollection
    {
        return SeriesResource::collection(
            $this->series($request, $press)
                ->unless($request->user()->can('useEditorialTools', $press), fn (Builder $query) => $query->active())
                ->orderBy('seq')->orderBy('series_id')
                ->get()->each->setRelation('context', $press),
        );
    }

    /** The new series comes last. */
    public function store(SaveSeriesRequest $request, Press $press, SaveSeries $save): JsonResponse
    {
        $section = $press->sections()->make([
            'is_inactive' => false,
            'editor_restricted' => false,
            'featured' => false,
            'seq' => 1 + (int) $press->sections()->max('seq'),
        ])->setRelation('context', $press);

        return $this->describe($save->handle($section, $request->changes(), $request->editors(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Request $request, Press $press, Series $section): SeriesResource
    {
        return new SeriesResource($this->series($request, $press)->findOrFail($section->id)->setRelation('context', $press));
    }

    public function update(SaveSeriesRequest $request, Press $press, Series $section, SaveSeries $save): SeriesResource
    {
        return $this->describe($save->handle($section, $request->changes(), $request->editors(), $request->user()));
    }

    /** Only while nothing was submitted to it. */
    public function destroy(Press $press, Series $section, DeleteSeries $delete): Response
    {
        $delete->handle($section);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Press $press, SaveOrder $save): Response
    {
        $save->handle($press->sections()->orderBy('seq')->orderBy('series_id'), $request->ids());

        return response()->noContent();
    }

    /** @return Builder<Series> */
    private function series(Request $request, Press $press): Builder
    {
        return $press->sections()->getQuery()->with('categories')->when(
            $request->user()->can('manageSettings', $press),
            fn (Builder $query) => $query->with('automaticEditors'),
        );
    }

    private function describe(Series $section): SeriesResource
    {
        return new SeriesResource($section->load('automaticEditors', 'categories'));
    }
}
