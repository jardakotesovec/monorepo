<?php

namespace Pkp\Core\Localization;

use Pkp\Core\Package;

/**
 * Regions of countries by the second part of their ISO 3166-2 code, e.g. BC in
 * Canada. The names are English, from https://salsa.debian.org/iso-codes-team/iso-codes (LGPL 2.1).
 */
final class RegionNames
{
    /** @return string the code if there is no name */
    public static function of(string $country, string $region): string
    {
        return self::all()[$country][$region] ?? $region;
    }

    /** @return array<string, array<int|string, string>> */
    private static function all(): array
    {
        return once(fn () => json_decode((string) file_get_contents(Package::path('resources/data/regions.json')), true, flags: JSON_THROW_ON_ERROR));
    }
}
