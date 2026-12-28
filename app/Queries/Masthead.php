<?php

namespace App\Queries;

use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\UserGroupMembership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Who readers see as the editors of a journal, now and earlier, and who reviewed for it. */
final class Masthead
{
    /**
     * Those who have a role now and may be shown with it.
     *
     * @return Collection<int, MastheadRole> in the order of the journal, without roles that nobody has
     */
    public function current(Journal $journal): Collection
    {
        return $this->roles($journal, fn (Builder $memberships) => $memberships->active());
    }

    /**
     * Those who had one, with every period.
     *
     * @return Collection<int, MastheadRole>
     */
    public function history(Journal $journal): Collection
    {
        return $this->roles($journal, fn (Builder $memberships) => $memberships->where('date_end', '<=', now()));
    }

    /**
     * Those who completed a review in this year, by family name. Not for whom: that is confidential.
     *
     * @return Collection<int, User>
     */
    public function reviewers(Journal $journal, int $year): Collection
    {
        return User::query()
            ->whereIn('user_id', ReviewAssignment::query()
                ->whereIn('submission_id', $journal->submissions()->select('submission_id'))
                ->where('stage_id', WorkflowStage::Review)
                ->where('cancelled', false)
                ->where('date_completed', '>=', "$year-01-01")
                ->where('date_completed', '<', ($year + 1).'-01-01')
                ->select('reviewer_id'))
            ->get()
            ->sortBy($this->byName(...))
            ->values();
    }

    /**
     * @param  \Closure(Builder<UserGroupMembership>): mixed  $which
     * @return Collection<int, MastheadRole>
     */
    private function roles(Journal $journal, \Closure $which): Collection
    {
        $order = array_flip($journal->masthead_user_group_ids);
        $groups = $journal->userGroups()
            ->where('masthead', true)
            ->where('role_id', '!=', Role::Reviewer)
            ->get()
            ->sortBy(fn (UserGroup $group) => [$order[$group->id] ?? PHP_INT_MAX, $group->role_id->value, $group->id]);

        $memberships = UserGroupMembership::query()
            ->whereIn('user_group_id', $groups->modelKeys())
            ->where('masthead', true)
            ->tap($which)
            ->with('user')
            ->orderByDesc('date_start')
            ->get()
            ->groupBy('user_group_id');

        return $groups
            ->filter(fn (UserGroup $group) => $memberships->has($group->id))
            ->map(fn (UserGroup $group) => new MastheadRole($group, $memberships[$group->id]
                ->groupBy('user_id')
                ->map(fn (Collection $periods) => new MastheadMember($periods->first()->user, $periods->values()))
                ->sortBy(fn (MastheadMember $member) => $this->byName($member->user))
                ->values()))
            ->values();
    }

    private function byName(User $user): string
    {
        return mb_strtolower($user->family_name->best().' '.$user->given_name->best().' '.$user->username);
    }
}
