<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveRepresentativeRequest;
use App\Http\Resources\RepresentativeResource;
use App\Models\Representative;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Submission;

/** The agents and suppliers of a book. */
final class RepresentativeController
{
    public function index(Press $press, Submission $submission): AnonymousResourceCollection
    {
        return RepresentativeResource::collection($submission->representatives);
    }

    public function store(SaveRepresentativeRequest $request, Press $press, Submission $submission): JsonResponse
    {
        return new RepresentativeResource($submission->representatives()->create($request->changes()))->response()->setStatusCode(201);
    }

    public function update(SaveRepresentativeRequest $request, Press $press, Submission $submission, Representative $representative): RepresentativeResource
    {
        // A market has a field for each of the two.
        if ($representative->fill($request->changes())->isDirty('is_supplier') && $representative->isInUse()) {
            throw new StateConflict('representative_in_use', __('grid.catalogEntry.representativeType.inUse'));
        }

        $representative->save();

        return new RepresentativeResource($representative);
    }

    public function destroy(Press $press, Submission $submission, Representative $representative): Response
    {
        if ($representative->isInUse()) {
            throw new StateConflict('representative_in_use', __('manager.representative.inUse'));
        }

        $representative->delete();

        return response()->noContent();
    }
}
