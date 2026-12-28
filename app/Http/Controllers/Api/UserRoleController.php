<?php

namespace App\Http\Controllers\Api;

use App\Access\SelfLockout;
use App\Actions\Accounts\AssignRole;
use App\Actions\Accounts\EndRole;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Enums\Role;
use App\Events\MastheadVisibilityChanged;
use App\Exceptions\StateConflict;
use App\Http\Requests\AssignRoleRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserRoleResource;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroupMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The roles of a user in this journal. */
final readonly class UserRoleController
{
    public function __construct(private SelfLockout $lockout) {}

    /** At once and without a mail. To ask the person first, send an invitation. */
    public function store(AssignRoleRequest $request, Journal $journal, User $user, AssignRole $assign): JsonResponse
    {
        if ($user->disabled) {
            throw new StateConflict('user_disabled', __('grid.user.disableReasonDescription'));
        }

        $role = $assign->handle(
            $user,
            $journal->userGroups()->findOrFail($request->integer('userGroupId')),
            $request->date('startDate'),
            $request->date('endDate'),
            $request->validated('isOnMasthead'),
        );

        return new UserRoleResource($role)->response()->setStatusCode(201);
    }

    public function update(UpdateUserRoleRequest $request, Journal $journal, User $user, UserGroupMembership $membership): UserRoleResource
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
    public function destroy(Request $request, Journal $journal, User $user, UserGroupMembership $membership, EndRole $end): Response
    {
        $this->lockout->prevent($request->user(), $journal, fn () => $end->handle($membership, notify: true));

        return response()->noContent();
    }

    /** Ends all roles of the user in this journal, and tells the user. */
    public function destroyAll(Request $request, Journal $journal, User $user, EndRole $end, Audit $audit): Response
    {
        $this->lockout->prevent($request->user(), $journal, function () use ($journal, $user, $end, $audit) {
            $roles = $user->memberships()->notEnded()
                ->whereHas('userGroup', fn ($groups) => $groups->where('context_id', $journal->id))
                ->orderBy('user_group_id')
                ->get();
            $end->several($roles, notify: true);

            $audit->record(AuditEvent::RemovedFromJournal, ['targetUserId' => $user->id]);
        });

        return response()->noContent();
    }
}
