<?php

namespace App\Localization;

use App\Models\Journal;
use Carbon\CarbonInterface;

/** Dates in the format that the journal chose for the present language. */
final class Dates
{
    /** E.g. "2026-03-14". */
    public static function short(CarbonInterface $date, ?Journal $journal): string
    {
        return $date->translatedFormat(DateFormats::of($journal)['date_short']);
    }

    /** E.g. "March 14, 2026". */
    public static function long(CarbonInterface $date, ?Journal $journal): string
    {
        return $date->translatedFormat(DateFormats::of($journal)['date_long']);
    }
}
