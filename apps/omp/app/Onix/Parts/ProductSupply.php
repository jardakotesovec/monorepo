<?php

namespace App\Onix\Parts;

use App\Models\Market;
use App\Models\Representative;
use App\Onix\CodeList;
use App\Onix\Product;
use App\Onix\ProductWriter;

/** Where it can be bought, from whom, and what it costs there: one for every market. */
final readonly class ProductSupply
{
    private const string ACTIVE = '04';

    private const string AVAILABLE = '20';

    private const string PUBLISHER_TO_READERS = '09';

    private const string UNSPECIFIED = '00';

    /** Codes of BISAC. */
    private const string RETURNS = '02';

    private const string FREE_OF_CHARGE = '01';

    private const string ASK_THE_SUPPLIER = '04';

    private const string ZERO_RATED = 'Z';

    /** Types of prices that have the tax in them. */
    private const array WITH_TAX = ['02', '04', '07', '09', '12', '14', '17', '22', '24', '27', '34', '42'];

    /** @return list<array<string, mixed>> */
    public function of(Product $product): array
    {
        return $product->format->markets->map(fn (Market $market) => [
            'Market' => ['Territory' => Territory::of($market, $product) ?: $product->leaveOut('onix.leftOut.place', ['element' => 'Territory'])],
            'MarketPublishingDetail' => [
                'PublisherRepresentative' => $this->agent($this->representative($product, $market->agent_id), $product),
                'MarketPublishingStatus' => self::ACTIVE,
                'MarketDate' => $this->date($market, $product),
            ],
            'SupplyDetail' => [
                'Supplier' => $this->supplier($this->representative($product, $market->supplier_id), $product),
                'ReturnsConditions' => $this->returns($product),
                'ProductAvailability' => $product->code('ProductAvailability', CodeList::ProductAvailabilities, $product->format->product_availability_code) ?? self::AVAILABLE,
                ...$this->price($market, $product),
            ],
        ])->all();
    }

    private function representative(Product $product, ?int $id): ?Representative
    {
        return $product->book->representatives->find($id);
    }

    private function agent(?Representative $agent, Product $product): array
    {
        $role = $product->code('AgentRole', CodeList::AgentRoles, $agent?->role);

        return $role === null || blank($agent->name) ? [] : [
            'AgentRole' => $role,
            'AgentIdentifier' => $this->identifier($agent, 'AgentIDType', $product),
            'AgentName' => $agent->name,
            ...$this->contact($agent, $product),
            'Website' => $product->website('18', $agent->url),
        ];
    }

    /** The press itself if nobody else is named. */
    private function supplier(?Representative $supplier, Product $product): array
    {
        if ($supplier === null || blank($supplier->name)) {
            return [
                'SupplierRole' => self::PUBLISHER_TO_READERS,
                'SupplierName' => PublishingDetail::nameOfPublisher($product),
                'EmailAddress' => $product->email($product->press->contact_email),
                'Website' => $product->website('18', $product->home()),
            ];
        }

        return [
            'SupplierRole' => $product->code('SupplierRole', CodeList::SupplierRoles, $supplier->role) ?? self::UNSPECIFIED,
            'SupplierIdentifier' => $this->identifier($supplier, 'SupplierIDType', $product),
            'SupplierName' => $supplier->name,
            ...$this->contact($supplier, $product),
            'Website' => [$product->website('18', $supplier->url), $product->website('29', $product->address())],
        ];
    }

    private function identifier(Representative $representative, string $element, Product $product): array
    {
        $type = $product->code($element, CodeList::RepresentativeIdTypes, $representative->representative_id_type);

        return $type === null || blank($representative->representative_id_value) ? [] : [$element => $type, 'IDValue' => $representative->representative_id_value];
    }

    private function contact(Representative $representative, Product $product): array
    {
        return ['TelephoneNumber' => $representative->phone, 'EmailAddress' => $product->email($representative->email)];
    }

    private function date(Market $market, Product $product): array
    {
        $role = $product->code('MarketDateRole', CodeList::DateRoles, $market->market_date_role);

        return $role === null || blank($market->market_date) ? [] : [
            'MarketDateRole' => $role,
            'DateFormat' => $product->code('DateFormat', CodeList::DateFormats, $market->market_date_format),
            'Date' => $market->market_date,
        ];
    }

    private function returns(Product $product): array
    {
        $code = $product->code('ReturnsCode', CodeList::ReturnIndicators, $product->format->returnable_indicator_code);

        return $code === null ? [] : ['ReturnsCodeType' => self::RETURNS, 'ReturnsCode' => $code];
    }

    /** A price is more than nothing. Something has to be said in any case. */
    private function price(Market $market, Product $product): array
    {
        $price = $product->number('PriceAmount', $market->price);

        if ($price === null) {
            return ['UnpricedItemType' => is_numeric($market->price) && (float) $market->price === 0.0 ? self::FREE_OF_CHARGE : self::ASK_THE_SUPPLIER];
        }

        return ['Price' => [
            'PriceType' => $product->code('PriceType', CodeList::PriceTypes, $market->price_type_code),
            'Discount' => ['DiscountPercent' => $product->number('DiscountPercent', $market->discount, 100)],
            'PriceAmount' => $price,
            'Tax' => $this->tax($market, $price, $product),
            'CurrencyCode' => $product->code('CurrencyCode', CodeList::Currencies, $market->currency_code),
        ]];
    }

    /** ONIX wants to know how much the tax is. A press only says which rate it has, and that is a number only if it is zero. */
    private function tax(Market $market, string $price, Product $product): array
    {
        if (in_array($market->price_type_code, self::WITH_TAX, true) || (blank($market->tax_rate_code) && blank($market->tax_type_code))) {
            return [];
        }

        if ($market->tax_rate_code !== self::ZERO_RATED) {
            $product->leaveOut(ProductWriter::TAX_LEFT_OUT);

            return [];
        }

        return [
            'TaxType' => $product->code('TaxType', CodeList::TaxTypes, $market->tax_type_code),
            'TaxRateCode' => self::ZERO_RATED,
            'TaxRatePercent' => '0',
            'TaxableAmount' => $price,
        ];
    }
}
