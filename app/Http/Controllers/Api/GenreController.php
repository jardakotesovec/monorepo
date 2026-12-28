<?php

namespace App\Http\Controllers\Api;

use App\Actions\Files\RestoreDefaultGenres;
use App\Actions\SaveOrder;
use App\Exceptions\StateConflict;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\SaveGenreRequest;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** What files can be: "Article Text", "Data Set" … */
final class GenreController
{
    /** The genres that can be chosen, in the order of the journal. */
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return GenreResource::collection($journal->genres()->enabled()->orderBy('genre_id')->get());
    }

    /** The new genre comes last. */
    public function store(SaveGenreRequest $request, Journal $journal): JsonResponse
    {
        return new GenreResource($journal->genres()->create([
            ...$request->changes(),
            'enabled' => true,
            'seq' => (int) $journal->genres()->max('seq') + 1,
        ]))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Genre $genre): GenreResource
    {
        return new GenreResource($genre);
    }

    public function update(SaveGenreRequest $request, Journal $journal, Genre $genre): GenreResource
    {
        $genre->patch($request->changes())->save();

        return new GenreResource($genre);
    }

    /** Only while no file has it. One of the application is only hidden: it comes back with the defaults. */
    public function destroy(Journal $journal, Genre $genre): Response
    {
        if ($genre->submissionFiles()->exists()) {
            throw new StateConflict('genre_in_use', __('manager.genres.alertDelete'));
        }

        $genre->isDefault() ? $genre->update(['enabled' => false]) : $genre->delete();

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, SaveOrder $save): Response
    {
        $save->handle($journal->genres()->orderBy('genre_id'), $request->ids());

        return response()->noContent();
    }

    /** Bring back the genres of the application as they were. Those the journal has added stay. */
    public function restoreDefaults(Journal $journal, RestoreDefaultGenres $restore): AnonymousResourceCollection
    {
        $restore->handle($journal);

        return $this->index($journal);
    }
}
