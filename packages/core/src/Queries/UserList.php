<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Queries\Concerns\SearchesPeople;

/** The people of a context: everybody who has, had or will have a role in it. */
final class UserList
{
    use SearchesPeople;

    /**
     * @param  list<Role>  $roles  have one of these roles
     * @param  list<int>  $userGroupIds  are in one of these groups
     * @param  bool|null  $current  the role has not ended, or has; null for both
     * @param  bool  $byAddress  the search also looks at usernames and email addresses
     * @param  string|null  $identifier  the email address, username or ORCID iD of one person
     * @param  User|null  $manager  also accounts without any role here, as far as this user could change them
     * @param  int|null  $exceptId  the account that is left out
     */
    public function __construct(
        private readonly Context $context,
        private readonly array $roles = [],
        private readonly array $userGroupIds = [],
        private readonly ?bool $current = null,
        private readonly ?bool $disabled = null,
        private readonly ?string $search = null,
        private readonly bool $byAddress = false,
        private readonly string $sort = 'id',
        private readonly ?string $identifier = null,
        private readonly ?User $manager = null,
        private readonly ?int $exceptId = null,
    ) {}

    /** @return LengthAwarePaginator<int, User> */
    public function paginate(int $perPage): LengthAwarePaginator
    {
        $query = User::query()
            ->with(['memberships.userGroup', 'termRows'])
            ->where(fn (Builder $query) => $query
                ->whereHas('memberships', $this->filterRoles(...))
                ->when($this->includesOthers(), $this->addOthers(...)))
            ->when($this->exceptId !== null, fn (Builder $query) => $query->whereKeyNot($this->exceptId))
            ->when(filled($this->identifier), $this->filterIdentifier(...))
            ->when($this->disabled !== null, fn (Builder $query) => $query->where('disabled', $this->disabled));

        $this->searchPeople($query, $this->context, $this->search, $this->byAddress);

        return $this->order($query)->paginate($perPage);
    }

    /**
     * All conditions have to be true for the same role.
     *
     * @param  Builder<UserGroupMembership>  $query
     */
    private function filterRoles(Builder $query): void
    {
        $query
            ->when($this->current !== null, fn (Builder $query) => $this->current ? $query->notEnded() : $query->where('date_end', '<=', now()))
            ->whereHas('userGroup', fn (Builder $groups) => $groups
                ->where('context_id', $this->context->id)
                ->when($this->roles, fn (Builder $groups) => $groups->whereIn('role_id', $this->roles))
                ->when($this->userGroupIds, fn (Builder $groups) => $groups->whereIn('user_group_id', $this->userGroupIds)));
    }

    /** Who is looked for by a role has one. */
    private function includesOthers(): bool
    {
        return $this->byAddress && $this->manager !== null && ! $this->roles && ! $this->userGroupIds && $this->current === null;
    }

    /**
     * Managers do not learn who works for the contexts of others, see UserPolicy.
     *
     * @param  Builder<User>  $query
     */
    private function addOthers(Builder $query): void
    {
        $this->manager->isSiteAdmin()
            ? $query->orWhereRaw('1 = 1')
            : $query->orWhereDoesntHave('memberships', fn (Builder $roles) => $roles->notEnded());
    }

    /** @param Builder<User> $query */
    private function filterIdentifier(Builder $query): void
    {
        $orcid = preg_match('/^(?:https?:\/\/(?:sandbox\.)?orcid\.org\/)?((?:\d{4}-){3}\d{3}[\dX])$/iD', $this->identifier, $match) ? Str::upper($match[1]) : null;

        $query->where(fn (Builder $query) => $query
            ->when($this->byAddress, fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->whereLogin('email', $this->identifier))
                ->orWhere(fn (Builder $query) => $query->whereLogin('username', $this->identifier)))
            ->when($orcid, fn (Builder $query) => $query->orWhereHas('settingRows', fn (Builder $rows) => $rows
                ->where('setting_name', 'orcid')->whereLike('setting_value', "%$orcid")))
            // Without an address to look at and without an iD there is nobody.
            ->when(! $this->byAddress && ! $orcid, fn (Builder $query) => $query->whereRaw('1 = 0')));
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    private function order(Builder $query): Builder
    {
        $direction = Str::startsWith($this->sort, '-') ? 'desc' : 'asc';

        match (ltrim($this->sort, '-')) {
            'name' => $query->orderBy($this->name('familyName'), $direction)->orderBy($this->name('givenName'), $direction),
            'registeredAt' => $query->orderBy('date_registered', $direction),
            default => null,
        };

        return $query->orderBy('users.user_id', $direction);
    }

    /** The name in the reader's language if there is one. Who has no family name is sorted by the given name. */
    private function name(string $part): QueryBuilder
    {
        return User::query()->getConnection()->table('user_settings', 'name')
            ->select('setting_value')
            ->whereColumn('name.user_id', 'users.user_id')
            ->whereIn('setting_name', ['familyName', 'givenName'])
            ->where('setting_value', '<>', '')
            ->orderByRaw('CASE WHEN setting_name = ? THEN 0 ELSE 1 END', [$part])
            ->orderByRaw('CASE locale WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END', [app()->getLocale(), $this->context->primary_locale])
            ->orderBy('locale')
            ->limit(1);
    }
}
