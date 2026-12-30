<?php

namespace Pkp\Core\Counter;

use Illuminate\Support\Enumerable;

/** The reports of COUNTER, release 5, that make sense for what is published here. */
interface CounterReports
{
    /** @return list<ReportType> in the order of the standard */
    public function all(): array;

    /**
     * What was read in the months of the request. CounterNumbers gets it from the tables.
     *
     * @return Enumerable<int, ReportRow>
     */
    public function rows(ReportRequest $request): Enumerable;

    /**
     * What a row is about, in the words of the standard: Title, Platform, Publisher, Item_ID.
     * The numbers and the attributes that each report has are added to it.
     *
     * @return array<string, mixed>
     */
    public function describe(ReportRow $row, ReportRequest $request): array;
}
