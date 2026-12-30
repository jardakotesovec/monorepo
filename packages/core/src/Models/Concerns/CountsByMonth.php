<?php

namespace Pkp\Core\Models\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** Usage statistics with one row per month, which is stored as a number: 202601. */
trait CountsByMonth
{
    /** All of the months in which the two days are, and those between them. */
    #[Scope]
    protected function during(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereBetween('month', [(int) $from->format('Ym'), (int) $to->format('Ym')]);
    }
}
