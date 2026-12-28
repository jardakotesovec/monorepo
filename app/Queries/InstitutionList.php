<?php

namespace App\Queries;

use App\Models\Institution;
use App\Models\Journal;
use App\Queries\Concerns\QueriesFields;
use Illuminate\Database\Eloquent\Builder;

/** The institutions of a journal by name. */
final class InstitutionList
{
    use QueriesFields;

    /**
     * @param  string|null  $search  every word is in the name or in an IP address
     * @return Builder<Institution>
     */
    public function of(Journal $journal, ?string $search = null): Builder
    {
        $query = Institution::query()->whereBelongsTo($journal, 'journal');

        $this->searchFields($query, ['name'], $search, fn (Builder $query, string $pattern) => $query
            ->orWhereHas('ipRanges', fn (Builder $ranges) => $ranges->whereLike('ip_string', $pattern)));
        $this->orderByField($query, 'name');

        return $query->orderBy('institution_id');
    }
}
