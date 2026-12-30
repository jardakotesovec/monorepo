<?php

namespace App\Onix\Parts;

use App\Models\Market;
use App\Models\SalesRights;
use App\Onix\CodeList;
use App\Onix\Product;

/** The countries and regions of a market or of sales rights. */
final class Territory
{
    private const string WORLD = 'WORLD';

    /** @return array<string, string|null> empty if it is not said where */
    public static function of(Market|SalesRights $place, Product $product): array
    {
        if ($place instanceof SalesRights && $place->row_setting) {
            return ['RegionsIncluded' => self::WORLD];
        }

        $isWorld = in_array(self::WORLD, $place->regions_included ?? [], true);
        $countries = $product->codes('CountriesIncluded', CodeList::Countries, $place->countries_included);
        $regions = $product->codes('RegionsIncluded', CodeList::Regions, $place->regions_included);
        $exceptRegions = $product->codes('RegionsExcluded', CodeList::Regions, $place->regions_excluded);

        // Only from the world can countries be taken away.
        return match (true) {
            $countries !== null => ['CountriesIncluded' => $countries, 'RegionsIncluded' => $isWorld ? null : $regions, 'RegionsExcluded' => $exceptRegions],
            $isWorld => [
                'RegionsIncluded' => $regions,
                'CountriesExcluded' => $product->codes('CountriesExcluded', CodeList::Countries, $place->countries_excluded),
                'RegionsExcluded' => $exceptRegions,
            ],
            $regions !== null => ['RegionsIncluded' => $regions],
            default => [],
        };
    }
}
