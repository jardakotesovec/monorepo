<?php

namespace App\Http\Controllers\Api;

use App\Actions\SaveOrder;
use App\Actions\Website\DeleteWithImage;
use App\Actions\Website\SaveWithImage;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\SaveHighlightRequest;
use App\Http\Resources\HighlightResource;
use App\Models\Highlight;
use App\Models\Journal;
use App\Models\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Teasers on the home page of a journal or of the site. */
final class HighlightController
{
    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        return HighlightResource::collection(Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id')->get()
            ->each->setRelation('journal', $owner instanceof Journal ? $owner : null));
    }

    /** The new one comes last. */
    public function store(SaveHighlightRequest $request, Journal|Site $owner, SaveWithImage $save): JsonResponse
    {
        $highlight = Highlight::newFor($owner)->fill(['sequence' => 1 + (int) Highlight::query()->ofOwner($owner)->max('sequence')]);
        $save->handle($highlight, $request->changes(), $request->user());

        return new HighlightResource($highlight)->response()->setStatusCode(201);
    }

    public function show(Journal|Site $owner, Highlight $highlight): HighlightResource
    {
        return new HighlightResource($highlight);
    }

    public function update(SaveHighlightRequest $request, Journal|Site $owner, Highlight $highlight, SaveWithImage $save): HighlightResource
    {
        $save->handle($highlight, $request->changes(), $request->user());

        return new HighlightResource($highlight);
    }

    public function destroy(Journal|Site $owner, Highlight $highlight, DeleteWithImage $delete): Response
    {
        $delete->handle($highlight);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal|Site $owner, SaveOrder $save): Response
    {
        $save->handle(Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id'), $request->ids(), 'sequence');

        return response()->noContent();
    }
}
