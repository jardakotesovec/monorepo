<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Files\RestoreDefaultGenres;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Http\Requests\SaveGenreRequest;
use Pkp\Core\Http\Resources\GenreResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Genre;

/** What files can be: "Article Text", "Data Set" … */
final class GenreController
{
    /** The genres that can be chosen, in the order of the context. */
    public function index(Context $context): AnonymousResourceCollection
    {
        return GenreResource::collection($context->genres()->enabled()->orderBy('genre_id')->get());
    }

    /** The new genre comes last. */
    public function store(SaveGenreRequest $request, Context $context): JsonResponse
    {
        return new GenreResource($context->genres()->create([
            ...$request->changes(),
            'enabled' => true,
            'seq' => (int) $context->genres()->max('seq') + 1,
        ]))->response()->setStatusCode(201);
    }

    public function show(Context $context, Genre $genre): GenreResource
    {
        return new GenreResource($genre);
    }

    public function update(SaveGenreRequest $request, Context $context, Genre $genre): GenreResource
    {
        $genre->patch($request->changes())->save();

        return new GenreResource($genre);
    }

    /** Only while no file has it. One of the application is only hidden: it comes back with the defaults. */
    public function destroy(Context $context, Genre $genre): Response
    {
        if ($genre->submissionFiles()->exists()) {
            throw new StateConflict('genre_in_use', __('manager.genres.alertDelete'));
        }

        $genre->isDefault() ? $genre->update(['enabled' => false]) : $genre->delete();

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Context $context, SaveOrder $save): Response
    {
        $save->handle($context->genres()->orderBy('genre_id'), $request->ids());

        return response()->noContent();
    }

    /** Bring back the genres of the application as they were. Those the context has added stay. */
    public function restoreDefaults(Context $context, RestoreDefaultGenres $restore): AnonymousResourceCollection
    {
        $restore->handle($context);

        return $this->index($context);
    }
}
