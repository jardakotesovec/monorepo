<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Queries\Concerns\SearchesPeople;

final readonly class UserChoices implements Choices
{
    use SearchesPeople;

    public function page(Selection $selection, Context $context, User $user, ?string $search, array $filters, int $perPage): LengthAwarePaginator
    {
        /** @var Builder<User> $query */
        $query = $selection->of($context);
        $query->when($filters['userGroupIds'] ?? [], fn (Builder $query, array $ids) => $query
            ->whereHas('memberships', fn (Builder $memberships) => $memberships
                /** @var Builder<UserGroupMembership> $memberships */
                ->scopes('notEnded')
                ->whereIn('user_group_id', $ids)));
        $this->searchPeople($query, $context, $search, byAddress: true);

        return $query->paginate($perPage)->through($this->describe(...));
    }

    public function filters(Selection $selection, Context $context): array
    {
        return [
            new ChoiceFilter('userGroupIds', __('common.role'), __('grid.user.allRoles'), $context->userGroups()->orderBy('role_id')->orderBy('user_group_id')->get()
                ->map(fn (UserGroup $group) => ['value' => $group->id, 'label' => (string) $group->name])->all()),
        ];
    }

    /** @return array{id: int, title: string, note: string|null} */
    private function describe(User $user): array
    {
        return [
            'id' => $user->id,
            'title' => $user->name() ?: (string) $user->id,
            // Two people can have one name.
            'note' => "$user->username · $user->email",
        ];
    }
}
