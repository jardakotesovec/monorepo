<?php

namespace App\Http\Resources\Statistics;

use App\Http\Resources\Resource;
use App\Localization\CountryNames;
use App\Models\SubmissionGeoMetric;
use Illuminate\Http\Request;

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
