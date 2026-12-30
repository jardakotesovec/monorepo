<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Events\RolesEnded;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

/** Ends roles today. One that has not begun yet is taken back. */
final readonly class EndRole
{
    public function __construct(private AccessResolver $access, private Audit $audit) {}

    /** @param bool $notify tell the user by email */
    public function handle(UserGroupMembership $membership, bool $notify = false): void
    {
        if ($membership->hasEnded()) {
            throw new StateConflict('role_has_ended', __('account.roleHasEnded'));
        }

        $this->several(new Collection([$membership]), $notify);
    }

    /**
     * With one email for all of them.
     *
     * @param  Collection<int, UserGroupMembership>  $memberships  of one user in one context, none that has ended
     */
    public function several(Collection $memberships, bool $notify = false): void
    {
        if ($memberships->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($memberships, $notify) {
            foreach ($memberships as $membership) {
                $membership->isActive()
                    ? $membership->update(['date_end' => now()])
                    : $membership->delete();
                $this->audit->record(AuditEvent::RoleRemoved, ['targetUserId' => $membership->user_id, 'userGroupId' => $membership->user_group_id]);
            }

            $this->access->forget();
            $memberships->loadMissing('user');
            $userGroups = UserGroup::query()->findMany($memberships->pluck('user_group_id'));
            RolesEnded::dispatch($memberships->first()->user, $userGroups, $notify);
        });
    }
}
