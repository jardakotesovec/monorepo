<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

/** Who readers see as the editors of a context, now and earlier, and who reviewed for it. */
final class Masthead
{
    /**
     * Those who have a role now and may be shown with it.
     *
     * @return Collection<int, MastheadRole> in the order of the context, without roles that nobody has
     */
    public function current(Context $context): Collection
    {
        return $this->roles($context, fn (Builder $memberships) => $memberships->active());
    }

    /**
     * Those who had one, with every period.
     *
     * @return Collection<int, MastheadRole>
     */
    public function history(Context $context): Collection
    {
        return $this->roles($context, fn (Builder $memberships) => $memberships->where('date_end', '<=', now()));
    }

    /**
     * Those who completed a review in this year, by family name, without those from inside a press. Not for whom: that is confidential.
     *
     * @return Collection<int, User>
     */
    public function reviewers(Context $context, int $year): Collection
    {
        return User::query()
            ->whereIn('user_id', ReviewAssignment::query()
                ->whereIn('submission_id', $context->submissions()->select('submission_id'))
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
    private function roles(Context $context, \Closure $which): Collection
    {
        $order = array_flip($context->masthead_user_group_ids);
        $groups = $context->userGroups()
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
