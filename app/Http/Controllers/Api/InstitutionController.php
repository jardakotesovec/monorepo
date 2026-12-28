<?php

namespace App\Http\Controllers\Api;

use App\Actions\Institutions\SaveInstitution;
use App\Http\Requests\ListInstitutionsRequest;
use App\Http\Requests\SaveInstitutionRequest;
use App\Http\Resources\InstitutionResource;
use App\Models\Institution;
use App\Models\Journal;
use App\Queries\InstitutionList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Organisations whose readers are recognised by their IP addresses. */
final class InstitutionController
{
    public function index(ListInstitutionsRequest $request, Journal $journal, InstitutionList $list): AnonymousResourceCollection
    {
        $institutions = $list->of($journal, $request->validated('search'))->with('ipRanges')->paginate($request->perPage());
        $institutions->getCollection()->each->setRelation('journal', $journal);

        return InstitutionResource::collection($institutions);
    }

    public function store(SaveInstitutionRequest $request, Journal $journal, SaveInstitution $save): JsonResponse
    {
        $institution = $journal->institutions()->make();
        $save->handle($institution, $request->changes(), $request->ipRanges());

        return $this->show($journal, $institution)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Institution $institution): InstitutionResource
    {
        return new InstitutionResource($institution->load('ipRanges'));
    }

    public function update(SaveInstitutionRequest $request, Journal $journal, Institution $institution, SaveInstitution $save): InstitutionResource
    {
        $save->handle($institution, $request->changes(), $request->ipRanges());

        return $this->show($journal, $institution);
    }

    /** Subscriptions and statistics keep it. */
    public function destroy(Journal $journal, Institution $institution): Response
    {
        $institution->delete();

        return response()->noContent();
    }
}
