<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\SearchPhrase;

/** The contexts of the installation, in the order of the administrators. */
final class ContextList
{
    /** @return Builder<Context> all for an administrator, for others those in which they have a role */
    public function for(User $user, ?string $search = null, ?bool $enabled = null): Builder
    {
        return Context::query()
            ->when(! $user->isSiteAdmin(), fn (Builder $query) => $query
                ->whereIn(ApplicationDefinition::current()->context()->key, UserGroupMembership::query()
                    ->active()
                    ->where('user_id', $user->id)
                    ->join('user_groups', 'user_groups.user_group_id', '=', 'user_user_groups.user_group_id')
                    ->select('user_groups.context_id')))
            ->when($enabled !== null, fn (Builder $query) => $query->where('enabled', $enabled))
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->orderBy('seq')
            ->orderBy(ApplicationDefinition::current()->context()->key);
    }

    /** @param Builder<Context> $query */
    private function search(Builder $query, string $search): void
    {
        foreach (SearchPhrase::words($search) as $word) {
            $pattern = SearchPhrase::containing($word);

            $query->where(fn (Builder $query) => $query
                ->whereLike('path', $pattern)
                ->orWhereHas('settingRows', fn ($rows) => $rows
                    ->whereIn('setting_name', ['name', 'acronym', 'abbreviation'])
                    ->whereLike('setting_value', $pattern)));
        }
    }
}
