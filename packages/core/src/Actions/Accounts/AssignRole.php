<?php

namespace Pkp\Core\Actions\Accounts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

final readonly class AssignRole
{
    public function __construct(private AccessResolver $access, private Audit $audit) {}

    /**
     * @param  CarbonInterface|null  $from  now if null or past
     * @param  bool|null  $masthead  whether the person is listed in public; by default as the group says
     */
    public function handle(
        User $user,
        UserGroup $group,
        ?CarbonInterface $from = null,
        ?CarbonInterface $until = null,
        ?bool $masthead = null,
    ): UserGroupMembership {
        return DB::transaction(function () use ($user, $group, $from, $until, $masthead) {
            // Two requests at the same time must not give the role twice.
            User::lockRow($user->id);

            if ($user->memberships()->notEnded()->where('user_group_id', $group->id)->exists()) {
                throw new StateConflict('has_role_already', __('invitation.userRoleAssignment.validation.error.addUserRoles.userGroupAssignedToUser'));
            }

            return $this->create($user, $group, $from?->isFuture() ? $from : now(), $until, $masthead);
        });
    }

    /**
     * For a time that may be over already, or began before today, e.g. when
     * somebody comes from another installation.
     *
     * @param  CarbonInterface|null  $from  null if nobody knows
     * @param  bool|null  $masthead  as in handle()
     *
     * @throws StateConflict if the user has the role in a part of that time
     */
    public function forPeriod(User $user, UserGroup $group, ?CarbonInterface $from, ?CarbonInterface $until, ?bool $masthead = null): UserGroupMembership
    {
        return DB::transaction(function () use ($user, $group, $from, $until, $masthead) {
            User::lockRow($user->id);

            $isHeld = $user->memberships()->where('user_group_id', $group->id)
                ->when($from, fn (Builder $roles) => $roles->where(fn (Builder $roles) => $roles->whereNull('date_end')->orWhere('date_end', '>', $from)))
                ->when($until, fn (Builder $roles) => $roles->where(fn (Builder $roles) => $roles->whereNull('date_start')->orWhere('date_start', '<', $until)))
                ->exists();

            if ($isHeld) {
                throw new StateConflict('has_role_already', __('invitation.userRoleAssignment.validation.error.addUserRoles.userGroupAssignedToUser'));
            }

            return $this->create($user, $group, $from, $until, $masthead);
        });
    }

    private function create(User $user, UserGroup $group, ?CarbonInterface $from, ?CarbonInterface $until, ?bool $masthead): UserGroupMembership
    {
        $membership = $user->memberships()->create([
            'user_group_id' => $group->id,
            'date_start' => $from,
            'date_end' => $until,
            // Reviewers are listed by what they did, not by choice.
            'masthead' => $group->role_id === Role::Reviewer || ($masthead ?? $group->masthead),
        ]);

        $this->access->forget();
        $this->audit->record(AuditEvent::RoleAssigned, ['targetUserId' => $user->id, 'userGroupId' => $group->id]);

        return $membership->setRelation('userGroup', $group);
    }
}
