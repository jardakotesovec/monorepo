<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\MarkPublicationChanged;
use App\Http\Requests\Publications\SaveDataCitationRequest;
use App\Http\Resources\Publications\DataCitationResource;
use App\Models\DataCitation;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The datasets that a version is based on or refers to. */
final readonly class DataCitationController
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function index(Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        return DataCitationResource::collection($publication->dataCitations()->get());
    }

    public function store(SaveDataCitationRequest $request, Journal $journal, Submission $submission, Publication $publication): JsonResponse
    {
        return $this->save($request, $publication, $publication->dataCitations()->make())->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, Publication $publication, DataCitation $dataCitation): DataCitationResource
    {
        return new DataCitationResource($dataCitation);
    }

    public function update(SaveDataCitationRequest $request, Journal $journal, Submission $submission, Publication $publication, DataCitation $dataCitation): DataCitationResource
    {
        return $this->save($request, $publication, $dataCitation);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, DataCitation $dataCitation): Response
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
