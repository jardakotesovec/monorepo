<?php

namespace Pkp\Core\Usage;

/** What readers can open here and where that is counted. */
interface UsageTables
{
    /** SQL for a visitor: an address with a browser within an hour of the clock. */
    public const string VISITOR = 'concat(ip, user_agent, extract(hour from date))';

    /**
     * Things that a visit can be about. In the log a column has its name in camel case: submission_id is submissionId.
     *
     * @return array<string, array{string, string}> column => table, key
     */
    public function references(): array;

    /** @return list<DailyTable> a kind of visit that is in none of them is not counted */
    public function daily(): array;

    /**
     * The numbers of COUNTER for a work on one day.
     *
     * @return array<string, string> column => SQL that adds up the visits
     */
    public function counterColumns(): array;

    /** Whether readers can open the full text from JATS. */
    public function hasJats(): bool;
}
