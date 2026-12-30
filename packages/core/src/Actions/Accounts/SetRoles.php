<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;

/** The roles of somebody in a context as a whole: gives those that are missing and ends the others, without an email. */
final readonly class SetRoles
{
    public function __construct(private AssignRole $assignRole, private EndRole $endRole) {}

    /**
     * @param  list<int>  $userGroupIds  of the context
     * @param  list<int>|null  $mastheadIds  the roles with which the person is listed in public; null leaves it as it is
     */
    public function handle(User $user, Context $context, array $userGroupIds, ?array $mastheadIds): void
    {
        DB::transaction(function () use ($user, $context, $userGroupIds, $mastheadIds) {
            /** @var Collection<int, UserGroupMembership> $present */
            $present = $user->memberships()->notEnded()->with('userGroup')
                ->whereHas('userGroup', fn ($groups) => $groups->where('context_id', $context->id))
                ->get();
            [$kept, $over] = $present->partition(fn (UserGroupMembership $role) => in_array($role->user_group_id, $userGroupIds, true));

            // First the new ones, so that nobody is without a role in between.
            foreach ($context->userGroups()->findMany(array_diff($userGroupIds, $present->pluck('user_group_id')->all())) as $group) {
                $this->assignRole->handle($user, $group, masthead: $mastheadIds === null ? null : in_array($group->id, $mastheadIds, true));
            }

            $this->endRole->several($over);

            if ($mastheadIds !== null) {
                // Reviewers are listed by what they did, not by choice.
                $kept->reject(fn (UserGroupMembership $role) => $role->userGroup->role_id === Role::Reviewer)
                    ->each(fn (UserGroupMembership $role) => $role->update(['masthead' => in_array($role->user_group_id, $mastheadIds, true)]));
            }
        });
    }
}
