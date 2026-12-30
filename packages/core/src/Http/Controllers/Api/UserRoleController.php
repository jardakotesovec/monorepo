<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\SelfLockout;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Actions\Accounts\EndRole;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\MastheadVisibilityChanged;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\AssignRoleRequest;
use Pkp\Core\Http\Requests\UpdateUserRoleRequest;
use Pkp\Core\Http\Resources\UserRoleResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;

/** The roles of a user in this context. */
final readonly class UserRoleController
{
    public function __construct(private SelfLockout $lockout) {}

    /** At once and without a mail. To ask the person first, send an invitation. */
    public function store(AssignRoleRequest $request, Context $context, User $user, AssignRole $assign): JsonResponse
    {
        if ($user->disabled) {
            throw new StateConflict('user_disabled', __('grid.user.disableReasonDescription'));
        }

        $role = $assign->handle(
            $user,
            $context->userGroups()->findOrFail($request->integer('userGroupId')),
            $request->date('startDate'),
            $request->date('endDate'),
            $request->validated('isOnMasthead'),
        );

        return new UserRoleResource($role)->response()->setStatusCode(201);
    }

    public function update(UpdateUserRoleRequest $request, Context $context, User $user, UserGroupMembership $membership): UserRoleResource
    {
        if ($membership->userGroup->role_id === Role::Reviewer) {
            throw new StateConflict('role_not_possible', __('account.roleNotPossible'));
        }

        DB::transaction(function () use ($request, $membership) {
            $membership->update(['masthead' => $request->boolean('isOnMasthead')]);

            // The user gets a mail about it.
            if ($membership->wasChanged('masthead')) {
                MastheadVisibilityChanged::dispatch($membership);
            }
        });

        return new UserRoleResource($membership);
    }

    /** Ends the role today and tells the user. */
    public function destroy(Request $request, Context $context, User $user, UserGroupMembership $membership, EndRole $end): Response
    {
        $this->lockout->prevent($request->user(), $context, fn () => $end->handle($membership, notify: true));

        return response()->noContent();
    }

    /** Ends all roles of the user in this context, and tells the user. */
    public function destroyAll(Request $request, Context $context, User $user, EndRole $end, Audit $audit): Response
    {
        $this->lockout->prevent($request->user(), $context, function () use ($context, $user, $end, $audit) {
            $roles = $user->memberships()->notEnded()
                ->whereHas('userGroup', fn ($groups) => $groups->where('context_id', $context->id))
                ->orderBy('user_group_id')
                ->get();
            $end->several($roles, notify: true);

            $audit->record(AuditEvent::RemovedFromContext, ['targetUserId' => $user->id]);
        });

        return response()->noContent();
    }
}
