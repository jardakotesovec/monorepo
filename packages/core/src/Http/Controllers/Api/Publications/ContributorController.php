<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Publications\DeleteContributor;
use Pkp\Core\Actions\Publications\SaveContributor;
use Pkp\Core\Http\Requests\Publications\SaveContributorRequest;
use Pkp\Core\Http\Resources\Publications\ContributorResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The people and organisations that a version names. The primary contact is a property of the publication. */
final class ContributorController
{
    public function index(Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $contributors = $publication->contributors()->with(ContributorResource::RELATIONS)->withExists('authorResponses')->get();

        return ContributorResource::collection($contributors->each->setRelation('publication', $publication));
    }

    public function store(SaveContributorRequest $request, Context $context, Submission $submission, Publication $publication, SaveContributor $save): JsonResponse
    {
        return $this->describe($publication, $save->handle($publication, new Contributor, $request->changes(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, Publication $publication, Contributor $contributor): ContributorResource
    {
        return $this->describe($publication, $contributor);
    }

    public function update(SaveContributorRequest $request, Context $context, Submission $submission, Publication $publication, Contributor $contributor, SaveContributor $save): ContributorResource
    {
        return $this->describe($publication, $save->handle($publication, $contributor, $request->changes(), $request->user()));
    }

    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, Contributor $contributor, DeleteContributor $delete): Response
    {
        $delete->handle($publication, $contributor, $request->user());

        return response()->noContent();
    }

    private function describe(Publication $publication, Contributor $contributor): ContributorResource
    {
        return new ContributorResource($contributor->load(ContributorResource::RELATIONS)->loadExists('authorResponses')->setRelation('publication', $publication));
    }
}
