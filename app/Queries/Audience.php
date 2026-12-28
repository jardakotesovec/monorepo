<?php

namespace App\Queries;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Support\Collection;

/** Everybody with a role in a journal, to be told about news. The Notifier leaves out those who do not want to hear of it. */
final class Audience
{
    public const int PER_JOB = 50;

    /** @return Collection<int, list<int>> ids of users, in parts for one job each */
    public function of(Journal $journal): Collection
    {
        return User::query()->inRole($journal)
            ->orderBy('user_id')
            ->pluck('user_id')
            ->map(fn (mixed $id) => (int) $id)
            ->chunk(self::PER_JOB)
            ->map(fn (Collection $ids) => array_values($ids->all()));
    }
}
