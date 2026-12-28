<?php

namespace App\Queries;

use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroupMembership;
use App\Support\SearchPhrase;
use Illuminate\Database\Eloquent\Builder;

/** The journals of the installation, in the order of the administrators. */
final class JournalList
{
    /** @return Builder<Journal> all for an administrator, for others those in which they have a role */
    public function for(User $user, ?string $search = null, ?bool $enabled = null): Builder
    {
        return Journal::query()
            ->when(! $user->isSiteAdmin(), fn (Builder $query) => $query
                ->whereIn('journal_id', UserGroupMembership::query()
                    ->active()
                    ->where('user_id', $user->id)
                    ->join('user_groups', 'user_groups.user_group_id', '=', 'user_user_groups.user_group_id')
                    ->select('user_groups.context_id')))
            ->when($enabled !== null, fn (Builder $query) => $query->where('enabled', $enabled))
            ->when($search, fn (Builder $query) => $this->search($query, $search))
            ->orderBy('seq')
            ->orderBy('journal_id');
    }

    /** @param Builder<Journal> $query */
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
