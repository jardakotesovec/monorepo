<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\MarkPublicationChanged;
use App\Http\Requests\Publications\SaveFunderRequest;
use App\Http\Resources\Publications\FunderResource;
use App\Models\Funder;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Who paid for the research. The same for all versions of a submission. */
final readonly class FunderController
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function index(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return FunderResource::collection($submission->funders()->get());
    }

    public function store(SaveFunderRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        return $this->save($request, $submission, $submission->funders()->make())->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, Funder $funder): FunderResource
    {
        return new FunderResource($funder);
    }

    public function update(SaveFunderRequest $request, Journal $journal, Submission $submission, Funder $funder): FunderResource
    {
        return $this->save($request, $submission, $funder);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Funder $funder): Response
    {
        DB::transaction(function () use ($request, $submission, $funder) {
            $funder->delete();
            $this->mark->handle($submission->currentPublication->setRelation('submission', $submission), $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }

    private function save(SaveFunderRequest $request, Submission $submission, Funder $funder): FunderResource
    {
        DB::transaction(function () use ($request, $submission, $funder) {
            $funder->patch($request->changes())->save();
            $this->mark->handle($submission->currentPublication->setRelation('submission', $submission), $request->user(), isMetadata: false);
        });

        return new FunderResource($funder->unsetRelation('organization')->load('organization'));
    }
}
