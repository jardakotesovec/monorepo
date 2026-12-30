<?php

namespace UsersXml\Import;

use Carbon\CarbonImmutable;

/** Reads dates in any of the usual ways in which people and programs write them. */
final class Moment
{
    /** Null if it is not a date of the calendar, e.g. "soon", "tomorrow", "2027-02-30" or a number of seconds. */
    public static function parse(string $value): ?CarbonImmutable
    {
        $parts = date_parse($value);

        // PHP only warns about the 30th of February, and would take the 2nd of March.
        if ($parts['error_count'] > 0 || $parts['warning_count'] > 0 || in_array(false, [$parts['year'], $parts['month'], $parts['day']], true)
            || $parts['year'] < 1000 || $parts['year'] > 9999) {
            return null;
        }

        $day = CarbonImmutable::create($parts['year'], $parts['month'], $parts['day']);

        // With a wrong name of the day, PHP would go on to the next such day.
        if (isset($parts['relative']['weekday']) && $day->dayOfWeek !== $parts['relative']['weekday']) {
            return null;
        }

        return CarbonImmutable::parse(CarbonImmutable::parse($value)->toDateTimeString());
    }
}
