<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\CreateVersion;
use App\Actions\Publications\DeletePublication;
use App\Actions\Publications\NumberVersion;
use App\Actions\Publications\UpdatePublication;
use App\Http\Requests\Publications\UpdatePublicationRequest;
use App\Http\Requests\Publications\VersionRequest;
use App\Http\Resources\Publications\PublicationResource;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** The versions of a submission. The list of them is a part of the submission. */
final class PublicationController
{
    public function show(Journal $journal, Submission $submission, Publication $publication): PublicationResource
    {
        return new PublicationResource($publication->load(PublicationResource::RELATIONS));
    }

    public function update(UpdatePublicationRequest $request, Journal $journal, Submission $submission, Publication $publication, UpdatePublication $update): PublicationResource
    {
        $update->handle($publication, $request->changes(), $request->user());

        return new PublicationResource($publication->fresh(PublicationResource::RELATIONS));
    }

    public function destroy(Journal $journal, Submission $submission, Publication $publication, DeletePublication $delete): Response
    {
        $delete->handle($publication, request()->user());

        return response()->noContent();
    }

    /** A new version made from this one. */
    public function storeVersion(VersionRequest $request, Journal $journal, Submission $submission, Publication $publication, CreateVersion $create): JsonResponse
    {
        $version = $create->handle(
            $publication,
            $request->stage(),
            $request->boolean('isMinor', true),
            $request->user(),
            $request->validated('reviewRoundIds'),
        );

        return new PublicationResource($version->fresh(PublicationResource::RELATIONS))->response()->setStatusCode(201);
    }

    /** Say what kind of version this is. It gets the next number of its kind. */
    public function number(VersionRequest $request, Journal $journal, Submission $submission, Publication $publication, NumberVersion $number): PublicationResource
    {
        $number->handle($publication, $request->stage(), $request->boolean('isMinor', true), $request->user());

        return new PublicationResource($publication->fresh(PublicationResource::RELATIONS));
    }
}
