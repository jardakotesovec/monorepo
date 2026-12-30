<?php

namespace Pkp\Core\Http\Resources\Statistics;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Localization\CountryNames;
use Pkp\Core\Models\SubmissionGeoMetric;

/**
 * Regions are the second part of an ISO 3166-2 code, e.g. BC in Canada.
 *
 * @mixin SubmissionGeoMetric
 */
final class PlaceViewsResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'country' => $this->country,
            'countryName' => CountryNames::all()[$this->country] ?? $this->country,
            'region' => $this->region ?: null,
            'city' => $this->city ?: null,
            'views' => (int) $this->getAttribute('total'),
            'uniqueViews' => (int) $this->getAttribute('unique_total'),
        ];
    }
}
