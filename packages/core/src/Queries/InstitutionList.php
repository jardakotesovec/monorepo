<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;
use Pkp\Core\Queries\Concerns\QueriesFields;

/** The institutions of a context by name. */
final class InstitutionList
{
    use QueriesFields;

    /**
     * @param  string|null  $search  every word is in the name or in an IP address
     * @return Builder<Institution>
     */
    public function of(Context $context, ?string $search = null): Builder
    {
        $query = Institution::query()->whereBelongsTo($context, 'context');

        $this->searchFields($query, ['name'], $search, fn (Builder $query, string $pattern) => $query
            ->orWhereHas('ipRanges', fn (Builder $ranges) => $ranges->whereLike('ip_string', $pattern)));
        $this->orderByField($query, 'name');

        return $query->orderBy('institution_id');
    }
}
