<?php

namespace App\Queries\Statistics;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** How many people have each of the roles. */
final class UserStatistics
{
    /** As they stand on the page. Site administration is no role of a journal. */
    private const array ROLES = [
        Role::Manager, Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer, Role::Reader, Role::SubscriptionManager,
    ];

    /**
     * @param  string|null  $from  day of the registration
     * @return array{total: int, roles: array<int, int>} by value of the role
     */
    public function count(Journal $journal, ?string $from = null, ?string $until = null, bool $disabled = false): array
    {
        $memberships = DB::table('user_user_groups')
            ->join('user_groups', 'user_groups.user_group_id', 'user_user_groups.user_group_id')
            ->where('user_groups.context_id', $journal->id)
            ->where(fn ($query) => $query->whereNull('user_user_groups.date_end')->orWhere('user_user_groups.date_end', '>', now()))
            ->whereIn('user_user_groups.user_id', User::query()->toBase()
                ->where('disabled', $disabled ? 1 : 0)
                ->when($from, fn ($query) => $query->where('date_registered', '>=', $from))
                ->when($until, fn ($query) => $query->where('date_registered', '<', now()->parse($until)->addDay()->toDateString()))
                ->select('user_id'));

        $counts = $memberships->clone()->groupBy('role_id')->selectRaw('role_id, count(distinct user_user_groups.user_id) as users')->pluck('users', 'role_id');

        return [
            'total' => $memberships->distinct()->count('user_user_groups.user_id'),
            'roles' => collect(self::ROLES)->mapWithKeys(fn (Role $role) => [$role->value => (int) ($counts[$role->value] ?? 0)])->all(),
        ];
    }

    /** @return list<list<mixed>> with names, for a file */
    public function table(Journal $journal): array
    {
        $counts = $this->count($journal);

        return [
            [__('manager.users'), __('stats.total')],
            [__('stats.allUsers'), $counts['total']],
            ...array_map(fn (Role $role) => [$role->label(), $counts['roles'][$role->value]], self::ROLES),
        ];
    }
}
