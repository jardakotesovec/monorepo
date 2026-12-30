<?php

namespace Pkp\Core\Models\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** Usage statistics with one row per day. */
trait CountsByDay
{
    /** From the first to the last day, both included. */
    #[Scope]
    protected function during(Builder $query, CarbonInterface $from, CarbonInterface $to): void
    {
        $query->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')]);
    }
}
