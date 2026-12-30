<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Http\Requests\Publications\SaveDataCitationRequest;
use Pkp\Core\Http\Resources\Publications\DataCitationResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The datasets that a version is based on or refers to. */
final readonly class DataCitationController
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function index(Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        return DataCitationResource::collection($publication->dataCitations()->get());
    }

    public function store(SaveDataCitationRequest $request, Context $context, Submission $submission, Publication $publication): JsonResponse
    {
        return $this->save($request, $publication, $publication->dataCitations()->make())->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, Publication $publication, DataCitation $dataCitation): DataCitationResource
    {
        return new DataCitationResource($dataCitation);
    }

    public function update(SaveDataCitationRequest $request, Context $context, Submission $submission, Publication $publication, DataCitation $dataCitation): DataCitationResource
    {
        return $this->save($request, $publication, $dataCitation);
    }

    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, DataCitation $dataCitation): Response
    {
        DB::transaction(function () use ($request, $publication, $dataCitation) {
            $dataCitation->delete();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }

    private function save(SaveDataCitationRequest $request, Publication $publication, DataCitation $dataCitation): DataCitationResource
    {
        DB::transaction(function () use ($request, $publication, $dataCitation) {
            $dataCitation->patch($request->changes())->save();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return new DataCitationResource($dataCitation);
    }
}
