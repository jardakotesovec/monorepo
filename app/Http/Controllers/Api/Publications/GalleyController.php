<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\DeleteGalley;
use App\Actions\Publications\MarkPublicationChanged;
use App\Actions\Publications\SaveGalley;
use App\Http\Requests\Publications\SaveGalleyRequest;
use App\Http\Resources\Publications\GalleyResource;
use App\Models\Galley;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The forms in which a version can be read, e.g. PDF. */
final class GalleyController
{
    public function index(Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $galleys = $publication->galleys()->orderBy('galley_id')->with(GalleyResource::relations())->get();

        return GalleyResource::collection($galleys->each(fn (Galley $galley) => $galley->submissionFile?->setRelation('submission', $submission)));
    }

    public function store(SaveGalleyRequest $request, Journal $journal, Submission $submission, Publication $publication, SaveGalley $save): JsonResponse
    {
        return $this->describe($submission, $save->handle($publication, new Galley, $request->changes(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, Publication $publication, Galley $galley): GalleyResource
    {
        return $this->describe($submission, $galley);
    }

    public function update(SaveGalleyRequest $request, Journal $journal, Submission $submission, Publication $publication, Galley $galley, SaveGalley $save): GalleyResource
    {
        return $this->describe($submission, $save->handle($publication, $galley, $request->changes(), $request->user()));
    }

    /** With its file. */
    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, Galley $galley, DeleteGalley $delete, MarkPublicationChanged $mark): Response
    {
        DB::transaction(function () use ($request, $publication, $galley, $delete, $mark) {
            $delete->handle($galley, $request->user());
            $mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }

    private function describe(Submission $submission, Galley $galley): GalleyResource
    {
        $galley->load(GalleyResource::relations());
        $galley->submissionFile?->setRelation('submission', $submission);

        return new GalleyResource($galley);
    }
}
