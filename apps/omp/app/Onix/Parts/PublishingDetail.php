<?php

namespace App\Onix\Parts;

use App\Models\PublicationDate;
use App\Models\SalesRights;
use App\Onix\CodeList;
use App\Onix\Product;
use Illuminate\Support\Collection;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Models\Funder;

/** Who published it and paid for it, where and when, and where it may be sold. */
final readonly class PublishingDetail
{
    private const string PUBLISHER = '01';

    private const string FUNDER = '16';

    private const string DOI = '06';

    private const string ROR = '40';

    /** @return array<string, mixed> */
    public function of(Product $product): array
    {
        $salesRights = $this->salesRights($product);
        $isStamped = ContextIdentity::isNotedIn($product->publication);

        return [
            'Imprint' => ['ImprintName' => $product->format->imprint],
            'Publisher' => [
                [
                    'PublishingRole' => self::PUBLISHER,
                    'PublisherName' => self::nameOfPublisher($product),
                    'Website' => [$product->website('18', $product->home()), $product->website('29', $product->address())],
                ],
                ...$product->book->funders->filter(fn (Funder $funder) => filled($funder->displayName($product->locale)))
                    ->map(fn (Funder $funder) => $this->funder($funder, $product)),
            ],
            'CityOfPublication' => $isStamped ? $product->publication->publisher_location : $product->press->location,
            'PublishingDate' => $product->format->publicationDates->map(fn (PublicationDate $date) => $this->date($date, $product))->all(),
            'SalesRights' => $salesRights->map(fn (SalesRights $rights) => ['SalesRightsType' => $rights->type, 'Territory' => Territory::of($rights, $product)])->all(),
            'ROWSalesRightsType' => $salesRights->last(fn (SalesRights $rights) => $rights->row_setting)?->type,
        ];
    }

    /** Without one, the press itself. */
    public static function nameOfPublisher(Product $product): string
    {
        $press = PublishedContext::of($product->publication, $product->press);

        return $press->publisher ?? $press->name();
    }

    private function funder(Funder $funder, Product $product): array
    {
        return [
            'PublishingRole' => self::FUNDER,
            'PublisherIdentifier' => filled($funder->ror) ? ['PublisherIDType' => self::ROR, 'IDValue' => $funder->ror] : null,
            'PublisherName' => $funder->displayName($product->locale),
            'Funding' => array_map(fn (array $grant) => ['FundingIdentifier' => [
                filled($grant['grantNumber'] ?? null) ? ['FundingIDType' => '01', 'IDTypeName' => 'Award/Grant Number', 'IDValue' => $grant['grantNumber']] : [],
                filled($grant['grantDoi'] ?? null) ? ['FundingIDType' => self::DOI, 'IDValue' => $grant['grantDoi']] : [],
            ]], $funder->grants),
        ];
    }

    private function date(PublicationDate $date, Product $product): array
    {
        $role = $product->code('PublishingDateRole', CodeList::DateRoles, $date->role);

        return $role === null || blank($date->date) ? [] : [
            'PublishingDateRole' => $role,
            'Date' => ['@dateformat' => $product->code('dateformat', CodeList::DateFormats, $date->date_format), '#' => $date->date],
        ];
    }

    /** @return Collection<int, SalesRights> those that say what holds and where */
    private function salesRights(Product $product): Collection
    {
        return $product->format->salesRights->filter(function (SalesRights $rights) use ($product) {
            $isSomewhere = Territory::of($rights, $product) !== [];
            $isSomewhere || $product->leaveOut('onix.leftOut.place', ['element' => 'SalesRights']);

            return $isSomewhere && $product->code('SalesRightsType', CodeList::SalesRightsTypes, $rights->type) !== null;
        })->values();
    }
}
