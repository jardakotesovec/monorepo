<?php

namespace App\Models\Concerns;

/**
 * Holds in some countries and regions, except in others. The codes are those of the lists 91 and 49 of ONIX.
 *
 * @property list<string>|null $countries_included
 * @property list<string>|null $countries_excluded
 * @property list<string>|null $regions_included
 * @property list<string>|null $regions_excluded
 */
trait HasTerritory
{
    public const array TERRITORY = ['countries_included', 'countries_excluded', 'regions_included', 'regions_excluded'];

    public function initializeHasTerritory(): void
    {
        $this->mergeCasts(array_fill_keys(self::TERRITORY, 'array'));
        $this->attributes += array_fill_keys(self::TERRITORY, '[]');
    }
}
