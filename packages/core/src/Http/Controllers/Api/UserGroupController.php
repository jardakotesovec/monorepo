<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Accounts\SaveUserGroup;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\SaveUserGroupRequest;
use Pkp\Core\Http\Resources\UserGroupResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserGroup;

/** The roles of the context: what they are called, what they permit and where in the workflow they work. */
final class UserGroupController
{
    public function index(Context $context): AnonymousResourceCollection
    {
        return UserGroupResource::collection(
            $context->userGroups()->with('stages')->withExists('memberships')->orderBy('role_id')->orderBy('user_group_id')->get()
                ->each->setRelation('context', $context),
        );
    }

    public function store(SaveUserGroupRequest $request, Context $context, SaveUserGroup $save): JsonResponse
    {
        $group = $context->userGroups()->make()->setRelation('context', $context);
        $save->handle($group, $request->changes(), $request->stages() ?? [], $request->user());

        return $this->describe($group->refresh())->response()->setStatusCode(201);
    }

    public function show(Context $context, UserGroup $userGroup): UserGroupResource
    {
        return $this->describe($userGroup);
    }

    public function update(SaveUserGroupRequest $request, Context $context, UserGroup $userGroup, SaveUserGroup $save): UserGroupResource
    {
        $save->handle($userGroup, $request->changes(), $request->stages(), $request->user());

        return $this->describe($userGroup);
    }

    public function destroy(Context $context, UserGroup $userGroup, Audit $audit): Response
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
