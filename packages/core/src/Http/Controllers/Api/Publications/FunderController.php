<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Http\Requests\Publications\SaveFunderRequest;
use Pkp\Core\Http\Resources\Publications\FunderResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Submission;

/** Who paid for the research. The same for all versions of a submission. */
final readonly class FunderController
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function index(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return FunderResource::collection($submission->funders()->get());
    }

    public function store(SaveFunderRequest $request, Context $context, Submission $submission): JsonResponse
    {
        return $this->save($request, $submission, $submission->funders()->make())->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, Funder $funder): FunderResource
    {
        return new FunderResource($funder);
    }

    public function update(SaveFunderRequest $request, Context $context, Submission $submission, Funder $funder): FunderResource
    {
        return $this->save($request, $submission, $funder);
    }

    public function destroy(Request $request, Context $context, Submission $submission, Funder $funder): Response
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
