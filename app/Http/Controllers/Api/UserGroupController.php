<?php

namespace App\Http\Controllers\Api;

use App\Actions\Accounts\SaveUserGroup;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Exceptions\StateConflict;
use App\Http\Requests\SaveUserGroupRequest;
use App\Http\Resources\UserGroupResource;
use App\Models\Journal;
use App\Models\UserGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The roles of the journal: what they are called, what they permit and where in the workflow they work. */
final class UserGroupController
{
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return UserGroupResource::collection(
            $journal->userGroups()->with('stages')->withExists('memberships')->orderBy('role_id')->orderBy('user_group_id')->get()
                ->each->setRelation('journal', $journal),
        );
    }

    public function store(SaveUserGroupRequest $request, Journal $journal, SaveUserGroup $save): JsonResponse
    {
        $group = $journal->userGroups()->make()->setRelation('journal', $journal);
        $save->handle($group, $request->changes(), $request->stages() ?? [], $request->user());

        return $this->describe($group->refresh())->response()->setStatusCode(201);
    }

    public function show(Journal $journal, UserGroup $userGroup): UserGroupResource
    {
        return $this->describe($userGroup);
    }

    public function update(SaveUserGroupRequest $request, Journal $journal, UserGroup $userGroup, SaveUserGroup $save): UserGroupResource
    {
        $save->handle($userGroup, $request->changes(), $request->stages(), $request->user());

        return $this->describe($userGroup);
    }

    public function destroy(Journal $journal, UserGroup $userGroup, Audit $audit): Response
    {
        DB::transaction(function () use ($userGroup, $audit) {
            if ($userGroup->is_default || $userGroup->memberships()->lockForUpdate()->exists()) {
                throw new StateConflict('user_group_in_use', __($userGroup->is_default ? 'account.isDefaultRole' : 'account.isAssignedRole'));
            }

            $userGroup->delete();
            $audit->record(AuditEvent::UserGroupDeleted, ['userGroupId' => $userGroup->id]);
        });

        return response()->noContent();
    }

    private function describe(UserGroup $group): UserGroupResource
    {
        return new UserGroupResource($group->load('stages')->loadExists('memberships'));
    }
}
