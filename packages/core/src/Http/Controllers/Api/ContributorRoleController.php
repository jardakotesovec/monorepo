<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Contributors\DeleteContributorRole;
use Pkp\Core\Http\Requests\SaveContributorRoleRequest;
use Pkp\Core\Http\Resources\ContributorRoleResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;

/** What contributors can be, e.g. author or translator, in the words of the context. */
final class ContributorRoleController
{
    public function index(Context $context): AnonymousResourceCollection
    {
        return ContributorRoleResource::collection($context->contributorRoles()->withExists('contributors')->orderBy('contributor_role_id')->get()
            ->each->setRelation('context', $context));
    }

    public function store(SaveContributorRoleRequest $request, Context $context): JsonResponse
    {
        return new ContributorRoleResource($context->contributorRoles()->create($request->changes()))->response()->setStatusCode(201);
    }

    public function update(SaveContributorRoleRequest $request, Context $context, ContributorRole $contributorRole): ContributorRoleResource
    {
        $contributorRole->patch($request->changes())->save();

        return new ContributorRoleResource($contributorRole->loadExists('contributors'));
    }

    public function destroy(Context $context, ContributorRole $contributorRole, DeleteContributorRole $delete): Response
    {
        $delete->handle($contributorRole);

        return response()->noContent();
    }
}
