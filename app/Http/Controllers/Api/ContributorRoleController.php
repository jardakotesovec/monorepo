<?php

namespace App\Http\Controllers\Api;

use App\Actions\Contributors\DeleteContributorRole;
use App\Http\Requests\SaveContributorRoleRequest;
use App\Http\Resources\ContributorRoleResource;
use App\Models\ContributorRole;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** What contributors can be, e.g. author or translator, in the words of the journal. */
final class ContributorRoleController
{
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return ContributorRoleResource::collection($journal->contributorRoles()->withExists('contributors')->orderBy('contributor_role_id')->get()
            ->each->setRelation('journal', $journal));
    }

    public function store(SaveContributorRoleRequest $request, Journal $journal): JsonResponse
    {
        return new ContributorRoleResource($journal->contributorRoles()->create($request->changes()))->response()->setStatusCode(201);
    }

    public function update(SaveContributorRoleRequest $request, Journal $journal, ContributorRole $contributorRole): ContributorRoleResource
    {
        $contributorRole->patch($request->changes())->save();

        return new ContributorRoleResource($contributorRole->loadExists('contributors'));
    }

    public function destroy(Journal $journal, ContributorRole $contributorRole, DeleteContributorRole $delete): Response
    {
        $delete->handle($contributorRole);

        return response()->noContent();
    }
}
