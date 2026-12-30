<?php

namespace Pkp\Core\Queries\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Support\SearchPhrase;

/** Finds people by words: each has to be somewhere in what the context knows of them. */
trait SearchesPeople
{
    private const array TEXTS = ['givenName', 'familyName', 'preferredPublicName', 'affiliation', 'biography', 'orcid'];

    /**
     * @param  Builder<User>  $query
     * @param  bool  $byAddress  also look at usernames and email addresses
     */
    protected function searchPeople(Builder $query, Context $context, ?string $search, bool $byAddress): void
    {
        foreach (SearchPhrase::words($search) as $word) {
            $found = $this->havingWord(SearchPhrase::containing($word), $context, $byAddress);
            $query->whereIn('users.user_id', fn (QueryBuilder $ids) => $ids->select('user_id')->fromSub($found, 'found'));
        }
    }

    /**
     * Ids of people, each table read once. Conditions on every person took ten times as long with 60 000 accounts, and
     * MySQL reads a union again for every person if it is not in a table of its own.
     */
    private function havingWord(string $pattern, Context $context, bool $byAddress): QueryBuilder
    {
        $table = fn (string $name) => User::query()->getConnection()->table($name);

        return $table('user_settings')->select('user_id')->whereIn('setting_name', self::TEXTS)->whereLike('setting_value', $pattern)
            ->when($byAddress, fn (QueryBuilder $ids) => $ids->union(
                $table('users')->select('user_id')->whereLike('username', $pattern)->orWhereLike('email', $pattern),
            ))
            ->union($table('user_interests')->select('user_id')
                ->join('controlled_vocab_entry_settings as interests', 'interests.controlled_vocab_entry_id', '=', 'user_interests.controlled_vocab_entry_id')
                ->whereLike('interests.setting_value', $pattern))
            // Only the roles of this context. The others are not the reader's business.
            ->union($table('user_user_groups')->select('user_id')
                ->join('user_groups', 'user_groups.user_group_id', '=', 'user_user_groups.user_group_id')
                ->join('user_group_settings as names', 'names.user_group_id', '=', 'user_groups.user_group_id')
                ->where('user_groups.context_id', $context->id)
                ->where('names.setting_name', 'name')
                ->whereLike('names.setting_value', $pattern));
    }
}
