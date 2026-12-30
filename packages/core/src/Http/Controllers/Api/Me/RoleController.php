<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Actions\Accounts\AssignRole;
use Pkp\Core\Actions\Accounts\EndRole;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Http\Requests\Me\JoinRoleRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

/** Roles that people take on their own: reader, author, reviewer. All others are given by the context. */
final class RoleController
{
    /** The roles in this context that are open to everybody, and whether the user has them. */
    public function index(Request $request, Context $context): JsonResponse
    {
        return response()->json(['data' => $this->roles($request->user(), $context)]);
    }

    /** The contexts of the site that somebody can join, without this one. */
    public function elsewhere(Request $request, Context $context): JsonResponse
    {
        $present = $this->present($request->user());
        $inUse = $this->inUse($request->user());

        return response()->json(['data' => Context::query()->acceptsRegistrations()->whereKeyNot($context->id)
            ->with(['userGroups' => fn ($query) => $query->openToEverybody()->orderByDesc('role_id')->orderBy('user_group_id')])
            ->orderBy('seq')->orderBy(ApplicationDefinition::current()->context()->key)->get()
            ->reject(fn (Context $other) => $other->userGroups->isEmpty())
            ->map(fn (Context $other) => [
                'id' => $other->id,
                'path' => $other->path,
                'name' => (string) $other->name,
                'roles' => $other->userGroups->map(fn (UserGroup $group) => $this->describe($group, $present, $inUse))->all(),
            ])->values()]);
    }

    public function store(JoinRoleRequest $request, Context $context, AssignRole $assign): JsonResponse
    {
        $assign->handle($request->user(), $context->userGroups()->findOrFail($request->integer('userGroupId')));

        return response()->json(['data' => $this->roles($request->user(), $context)], 201);
    }

    public function destroy(Request $request, Context $context, UserGroup $userGroup, EndRole $end): Response
    {
        // The others are not the user's to give back, as nobody could take the work over.
        abort_unless($context->userGroups()->openToEverybody()->whereKey($userGroup->id)->exists(), 403);

        DB::transaction(fn () => $request->user()->memberships()->notEnded()->with(['userGroup', 'user'])
            ->where('user_group_id', $userGroup->id)->get()
            ->each(fn (UserGroupMembership $role) => $end->handle($role)));

        return response()->noContent();
    }

    /** @return list<array{userGroupId: int, name: mixed, role: string, hasRole: bool, isInUse: bool}> */
    private function roles(User $user, Context $context): array
    {
        $present = $this->present($user);
        $inUse = $this->inUse($user);

        // Reader, author, reviewer
        return $context->userGroups()->openToEverybody()->orderByDesc('role_id')->orderBy('user_group_id')->get()
            ->map(fn (UserGroup $group) => $this->describe($group, $present, $inUse))->all();
    }

    /** @return Collection<int, int> ids of the groups the user is in */
    private function present(User $user): Collection
    {
        return $user->memberships()->notEnded()->pluck('user_group_id');
    }

    /**
     * Without them the user could not open a submission or a review that goes on.
     *
     * @return Collection<int, int> ids of groups
     */
    private function inUse(User $user): Collection
    {
        $submitted = $user->stageAssignments()
            ->whereRelation('submission', 'status', SubmissionStatus::Queued)
            ->distinct()->pluck('user_group_id');
        $reviewsIn = Submission::query()->select('context_id')
            ->whereHas('reviewAssignments', fn (Builder $reviews) => $reviews->active()->whereNull('date_completed')->where('reviewer_id', $user->id));

        return $submitted->merge(UserGroup::query()->where('role_id', Role::Reviewer)->whereIn('context_id', $reviewsIn)->pluck('user_group_id'));
    }

    /**
     * @param  Collection<int, int>  $present
     * @param  Collection<int, int>  $inUse
     * @return array{userGroupId: int, name: mixed, role: string, hasRole: bool, isInUse: bool}
     */
    private function describe(UserGroup $group, Collection $present, Collection $inUse): array
    {
        return [
            'userGroupId' => $group->id,
            'name' => $group->name,
            'role' => Str::camel($group->role_id->name),
            'hasRole' => $present->contains($group->id),
            // Then the interface asks before it is given back.
            'isInUse' => $inUse->contains($group->id),
        ];
    }
}
