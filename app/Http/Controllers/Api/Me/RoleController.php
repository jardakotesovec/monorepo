<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\AssignRole;
use App\Actions\Accounts\EndRole;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Http\Requests\Me\JoinRoleRequest;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserGroupMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Roles that people take on their own: reader, author, reviewer. All others are given by the journal. */
final class RoleController
{
    /** The roles in this journal that are open to everybody, and whether the user has them. */
    public function index(Request $request, Journal $journal): JsonResponse
    {
        return response()->json(['data' => $this->roles($request->user(), $journal)]);
    }

    /** The journals of the site that somebody can join, without this one. */
    public function elsewhere(Request $request, Journal $journal): JsonResponse
    {
        $present = $this->present($request->user());
        $inUse = $this->inUse($request->user());

        return response()->json(['data' => Journal::query()->acceptsRegistrations()->whereKeyNot($journal->id)
            ->with(['userGroups' => fn ($query) => $query->openToEverybody()->orderByDesc('role_id')->orderBy('user_group_id')])
            ->orderBy('seq')->orderBy('journal_id')->get()
            ->reject(fn (Journal $other) => $other->userGroups->isEmpty())
            ->map(fn (Journal $other) => [
                'id' => $other->id,
                'path' => $other->path,
                'name' => (string) $other->name,
                'roles' => $other->userGroups->map(fn (UserGroup $group) => $this->describe($group, $present, $inUse))->all(),
            ])->values()]);
    }

    public function store(JoinRoleRequest $request, Journal $journal, AssignRole $assign): JsonResponse
    {
        $assign->handle($request->user(), $journal->userGroups()->findOrFail($request->integer('userGroupId')));

        return response()->json(['data' => $this->roles($request->user(), $journal)], 201);
    }

    public function destroy(Request $request, Journal $journal, UserGroup $userGroup, EndRole $end): Response
    {
        // The others are not the user's to give back, as nobody could take the work over.
        abort_unless($journal->userGroups()->openToEverybody()->whereKey($userGroup->id)->exists(), 403);

        DB::transaction(fn () => $request->user()->memberships()->notEnded()->with(['userGroup', 'user'])
            ->where('user_group_id', $userGroup->id)->get()
            ->each(fn (UserGroupMembership $role) => $end->handle($role)));

        return response()->noContent();
    }

    /** @return list<array{userGroupId: int, name: mixed, role: string, hasRole: bool, isInUse: bool}> */
    private function roles(User $user, Journal $journal): array
    {
        $present = $this->present($user);
        $inUse = $this->inUse($user);

        // Reader, author, reviewer
        return $journal->userGroups()->openToEverybody()->orderByDesc('role_id')->orderBy('user_group_id')->get()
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
