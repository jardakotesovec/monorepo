<?php

namespace Pkp\Galleys;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The forms in which a version can be read, e.g. PDF. */
final class GalleyController
{
    public function index(Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $galleys = $publication->galleys()->orderBy('galley_id')->with(GalleyResource::relations())->get();

        return GalleyResource::collection($galleys->each(fn (Galley $galley) => $galley->submissionFile?->setRelation('submission', $submission)));
    }

    public function store(SaveGalleyRequest $request, Context $context, Submission $submission, Publication $publication, SaveGalley $save): JsonResponse
    {
        return $this->describe($submission, $save->handle($publication, new Galley, $request->changes(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, Publication $publication, Galley $galley): GalleyResource
    {
        return $this->describe($submission, $galley);
    }

    public function update(SaveGalleyRequest $request, Context $context, Submission $submission, Publication $publication, Galley $galley, SaveGalley $save): GalleyResource
    {
        return $this->describe($submission, $save->handle($publication, $galley, $request->changes(), $request->user()));
    }

    /** With its file. */
    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, Galley $galley, DeleteGalley $delete, MarkPublicationChanged $mark): Response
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
