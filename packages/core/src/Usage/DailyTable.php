<?php

namespace Pkp\Core\Usage;

/** A table with the visits of each day, added up. */
final readonly class DailyTable
{
    /**
     * @param  list<string>  $by  the columns that tell its rows apart, besides the day
     * @param  array<int, list<string>>  $types  the kinds of visits that it counts (assoc_type) => the columns without which such a visit makes no sense
     */
    public function __construct(public string $name, public array $by, public array $types) {}
}
