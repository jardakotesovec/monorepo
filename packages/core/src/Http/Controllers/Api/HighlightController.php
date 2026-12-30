<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Actions\Website\DeleteWithImage;
use Pkp\Core\Actions\Website\SaveWithImage;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\SaveHighlightRequest;
use Pkp\Core\Http\Resources\HighlightResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Site;

/** Teasers on the home page of a context or of the site. */
final class HighlightController
{
    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        return HighlightResource::collection(Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id')->get()
            ->each->setRelation('context', $owner instanceof Context ? $owner : null));
    }

    /** The new one comes last. */
    public function store(SaveHighlightRequest $request, Context|Site $owner, SaveWithImage $save): JsonResponse
    {
        $highlight = Highlight::newFor($owner)->fill(['sequence' => 1 + (int) Highlight::query()->ofOwner($owner)->max('sequence')]);
        $save->handle($highlight, $request->changes(), $request->user());

        return new HighlightResource($highlight)->response()->setStatusCode(201);
    }

    public function show(Context|Site $owner, Highlight $highlight): HighlightResource
    {
        return new HighlightResource($highlight);
    }

    public function update(SaveHighlightRequest $request, Context|Site $owner, Highlight $highlight, SaveWithImage $save): HighlightResource
    {
        $save->handle($highlight, $request->changes(), $request->user());

        return new HighlightResource($highlight);
    }

    public function destroy(Context|Site $owner, Highlight $highlight, DeleteWithImage $delete): Response
    {
        $delete->handle($highlight);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Context|Site $owner, SaveOrder $save): Response
    {
        $save->handle(Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id'), $request->ids(), 'sequence');

        return response()->noContent();
    }
}
