<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Institutions\SaveInstitution;
use Pkp\Core\Http\Requests\ListInstitutionsRequest;
use Pkp\Core\Http\Requests\SaveInstitutionRequest;
use Pkp\Core\Http\Resources\InstitutionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;
use Pkp\Core\Queries\InstitutionList;

/** Organisations whose readers are recognised by their IP addresses. */
final class InstitutionController
{
    public function index(ListInstitutionsRequest $request, Context $context, InstitutionList $list): AnonymousResourceCollection
    {
        $institutions = $list->of($context, $request->validated('search'))->with('ipRanges')->paginate($request->perPage());
        $institutions->getCollection()->each->setRelation('context', $context);

        return InstitutionResource::collection($institutions);
    }

    public function store(SaveInstitutionRequest $request, Context $context, SaveInstitution $save): JsonResponse
    {
        $institution = $context->institutions()->make();
        $save->handle($institution, $request->changes(), $request->ipRanges());

        return $this->show($context, $institution)->response()->setStatusCode(201);
    }

    public function show(Context $context, Institution $institution): InstitutionResource
    {
        return new InstitutionResource($institution->load('ipRanges'));
    }

    public function update(SaveInstitutionRequest $request, Context $context, Institution $institution, SaveInstitution $save): InstitutionResource
    {
        $save->handle($institution, $request->changes(), $request->ipRanges());

        return $this->show($context, $institution);
    }

    /** Subscriptions and statistics keep it. */
    public function destroy(Context $context, Institution $institution): Response
    {
        $institution->delete();

        return response()->noContent();
    }
}
