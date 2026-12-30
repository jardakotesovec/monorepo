<?php

namespace NativeXml\Omp\Import;

use App\Models\PublicationFormat;
use App\Models\Representative;
use App\Onix\CodeList;
use Pkp\Core\ImportExport\Xml\Element;

/** Takes out of a `Product`, see Products, where a publication format may be sold, by whom and for how much. */
final readonly class Markets
{
    private const string WORLD = 'WORLD';

    private const string FREE_OF_CHARGE = '01';

    /** The own website of somebody. The others lead to the book. */
    private const string WEBSITE = '18';

    private const string PUBLISHER = '01';

    private const string PUBLISHER_TO_READERS = '09';

    public function take(Element $product, PublicationFormat $format, OnixReader $onix): void
    {
        $publishing = $product->child('PublishingDetail');
        $publishing && $this->takeSalesRights($publishing, $format, $onix);
        $publisher = array_find($publishing?->all('Publisher') ?? [], fn (Element $publisher) => $publisher->text('PublishingRole') === self::PUBLISHER);

        foreach ($product->all('ProductSupply') as $supply) {
            $this->takeMarket($supply, $format, $publisher?->text('PublisherName'), $onix);
        }
    }

    /** What holds in the rest of the world is written for the whole world, and its type once more by itself. */
    private function takeSalesRights(Element $publishing, PublicationFormat $format, OnixReader $onix): void
    {
        $rest = $onix->code($publishing, 'ROWSalesRightsType', CodeList::SalesRightsTypes);

        foreach ($publishing->all('SalesRights') as $rights) {
            $type = $onix->code($rights, 'SalesRightsType', CodeList::SalesRightsTypes);
            $territory = $onix->territory($rights->child('Territory'));
            $isRest = $type === $rest && $territory['regions_included'] === [self::WORLD];

            if ($type !== null) {
                $format->salesRights()->create(['type' => $type, 'row_setting' => $isRest, ...$isRest ? [] : $territory]);
            }
        }
    }

    private function takeMarket(Element $supply, PublicationFormat $format, ?string $publisher, OnixReader $onix): void
    {
        $publishing = $supply->child('MarketPublishingDetail');
        $date = $publishing?->child('MarketDate');
        [$day, $dateFormat] = $onix->date($date);
        $detail = $supply->child('SupplyDetail');
        $price = $detail?->child('Price');
        $tax = $price?->child('Tax');

        $format->markets()->create([
            ...$onix->territory($supply->child('Market')?->child('Territory')),
            // The table has no empty ones.
            'market_date_role' => $onix->code($date, 'MarketDateRole', CodeList::DateRoles) ?? '',
            'market_date_format' => $dateFormat,
            'market_date' => $day ?? '',
            'price' => $detail?->text('UnpricedItemType') === self::FREE_OF_CHARGE ? '0' : $onix->number($price, 'PriceAmount'),
            'discount' => $onix->number($price?->child('Discount'), 'DiscountPercent'),
            'currency_code' => $onix->code($price, 'CurrencyCode', CodeList::Currencies),
            'price_type_code' => $onix->code($price, 'PriceType', CodeList::PriceTypes),
            'tax_type_code' => $onix->code($tax, 'TaxType', CodeList::TaxTypes),
            'tax_rate_code' => $onix->code($tax, 'TaxRateCode', CodeList::TaxRates),
            'agent_id' => $this->agent($publishing?->child('PublisherRepresentative'), $format, $onix)?->id,
            'supplier_id' => $this->supplier($detail?->child('Supplier'), $format, $publisher, $onix)?->id,
        ]);
    }

    private function agent(?Element $agent, PublicationFormat $format, OnixReader $onix): ?Representative
    {
        return $agent === null ? null : $this->representative($agent, $format, [
            'is_supplier' => false,
            'role' => $onix->code($agent, 'AgentRole', CodeList::AgentRoles),
            'name' => $onix->text($agent, 'AgentName'),
        ], 'AgentIdentifier', 'AgentIDType', $onix);
    }

    /** Where nobody is named, the file says that the press itself sells the book. */
    private function supplier(?Element $supplier, PublicationFormat $format, ?string $publisher, OnixReader $onix): ?Representative
    {
        $isPress = $supplier?->text('SupplierRole') === self::PUBLISHER_TO_READERS && $supplier->text('SupplierName') === $publisher;

        return $supplier === null || $isPress ? null : $this->representative($supplier, $format, [
            'is_supplier' => true,
            'role' => $onix->code($supplier, 'SupplierRole', CodeList::SupplierRoles),
            'name' => $onix->text($supplier, 'SupplierName'),
        ], 'SupplierIdentifier', 'SupplierIDType', $onix);
    }

    /**
     * Every market names them again, but the book has them once.
     *
     * @param  array{is_supplier: bool, role: string|null, name: string|null}  $who
     */
    private function representative(Element $element, PublicationFormat $format, array $who, string $identifier, string $type, OnixReader $onix): ?Representative
    {
        if ($who['role'] === null || $who['name'] === null) {
            return null;
        }

        $website = array_find($element->all('Website'), fn (Element $website) => $website->text('WebsiteRole') === self::WEBSITE);

        return $format->publication->submission->representatives()->firstOrCreate([
            ...$who,
            'representative_id_type' => $onix->code($element->child($identifier), $type, CodeList::RepresentativeIdTypes),
            'representative_id_value' => $onix->text($element->child($identifier), 'IDValue'),
            'phone' => $onix->text($element, 'TelephoneNumber'),
            'email' => $onix->text($element, 'EmailAddress', ['email', 'max:255']),
            'url' => $onix->text($website, 'WebsiteLink', ['url:http,https', 'max:2047']),
        ]);
    }
}
