<?php

namespace Pkp\Core\Queries\Statistics;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** How many people have each of the roles that the context has a group for. */
final class UserStatistics
{
    /** As they stand on the page. Site administration is no role of a context. */
    private const array ROLES = [
        Role::Manager, Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer, Role::Reader, Role::SubscriptionManager,
    ];

    /**
     * @param  string|null  $from  day of the registration
     * @return array{total: int, roles: array<int, int>} by value of the role
     */
    public function count(Context $context, ?string $from = null, ?string $until = null, bool $disabled = false): array
    {
        $memberships = DB::table('user_user_groups')
            ->join('user_groups', 'user_groups.user_group_id', 'user_user_groups.user_group_id')
            ->where('user_groups.context_id', $context->id)
            ->where(fn ($query) => $query->whereNull('user_user_groups.date_end')->orWhere('user_user_groups.date_end', '>', now()))
            ->whereIn('user_user_groups.user_id', User::query()->toBase()
                ->where('disabled', $disabled ? 1 : 0)
                ->when($from, fn ($query) => $query->where('date_registered', '>=', $from))
                ->when($until, fn ($query) => $query->where('date_registered', '<', now()->parse($until)->addDay()->toDateString()))
                ->select('user_id'));

        $counts = $memberships->clone()->groupBy('role_id')->selectRaw('role_id, count(distinct user_user_groups.user_id) as users')->pluck('users', 'role_id');

        $roles = UserGroup::query()->whereBelongsTo($context, 'context')->pluck('role_id')->all();

        return [
            'total' => $memberships->distinct()->count('user_user_groups.user_id'),
            'roles' => collect(self::ROLES)->filter(fn (Role $role) => in_array($role, $roles, true))
                ->mapWithKeys(fn (Role $role) => [$role->value => (int) ($counts[$role->value] ?? 0)])->all(),
        ];
    }

    /** @return list<list<mixed>> with names, for a file */
    public function table(Context $context): array
    {
        $counts = $this->count($context);

        return [
            [__('manager.users'), __('stats.total')],
            [__('stats.allUsers'), $counts['total']],
            ...array_map(fn (int $role, int $people) => [Role::from($role)->label(), $people], array_keys($counts['roles']), $counts['roles']),
        ];
    }
}
