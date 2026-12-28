<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\DeleteContributor;
use App\Actions\Publications\SaveContributor;
use App\Http\Requests\Publications\SaveContributorRequest;
use App\Http\Resources\Publications\ContributorResource;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The people and organisations that a version names. The primary contact is a property of the publication. */
final class ContributorController
{
    public function index(Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $contributors = $publication->contributors()->with(ContributorResource::RELATIONS)->withExists('authorResponses')->get();

        return ContributorResource::collection($contributors->each->setRelation('publication', $publication));
    }

    public function store(SaveContributorRequest $request, Journal $journal, Submission $submission, Publication $publication, SaveContributor $save): JsonResponse
    {
        return $this->describe($publication, $save->handle($publication, new Contributor, $request->changes(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, Publication $publication, Contributor $contributor): ContributorResource
    {
        return $this->describe($publication, $contributor);
    }

    public function update(SaveContributorRequest $request, Journal $journal, Submission $submission, Publication $publication, Contributor $contributor, SaveContributor $save): ContributorResource
    {
        return $this->describe($publication, $save->handle($publication, $contributor, $request->changes(), $request->user()));
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, Contributor $contributor, DeleteContributor $delete): Response
    {
        $delete->handle($publication, $contributor, $request->user());

        return response()->noContent();
    }

    private function describe(Publication $publication, Contributor $contributor): ContributorResource
    {
        return new ContributorResource($contributor->load(ContributorResource::RELATIONS)->loadExists('authorResponses')->setRelation('publication', $publication));
    }
}
