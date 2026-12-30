<?php

namespace Pkp\Core\Localization;

use Carbon\CarbonInterface;
use Pkp\Core\Models\Context;

/** Dates in the format that the context chose for the present language. */
final class Dates
{
    /** E.g. "2026-03-14". */
    public static function short(CarbonInterface $date, ?Context $context): string
    {
        return $date->translatedFormat(DateFormats::of($context)['date_short']);
    }

    /** E.g. "March 14, 2026". */
    public static function long(CarbonInterface $date, ?Context $context): string
    {
        return $date->translatedFormat(DateFormats::of($context)['date_long']);
    }

    /** E.g. "2026-03-14 03:15 PM". */
    public static function shortWithTime(CarbonInterface $date, ?Context $context): string
    {
        return $date->translatedFormat(DateFormats::of($context)['datetime_short']);
    }
}
