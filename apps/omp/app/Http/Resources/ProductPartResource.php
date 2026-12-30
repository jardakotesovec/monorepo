<?php

namespace App\Http\Resources;

use App\Models\IdentificationCode;
use App\Models\Market;
use App\Models\PublicationDate;
use App\Models\SalesRights;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Http\Resources\Resource;

/**
 * An entry of one of the lists of a product, as SaveProductPartRequest takes it.
 *
 * @property IdentificationCode|Market|PublicationDate|SalesRights $resource
 */
final class ProductPartResource extends Resource
{
    private const array COLUMNS = [
        IdentificationCode::class => ['code', 'value'],
        PublicationDate::class => ['role', 'date_format', 'date'],
        SalesRights::class => ['type', ...SalesRights::TERRITORY],
        Market::class => [
            ...Market::TERRITORY, 'market_date_role', 'market_date_format', 'market_date', 'price', 'currency_code', 'price_type_code',
            'tax_rate_code', 'tax_type_code', 'discount', 'agent_id', 'supplier_id',
        ],
    ];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            ...collect($this->resource->only(self::COLUMNS[$this->resource::class]))->mapWithKeys(fn (mixed $value, string $column) => [Str::camel($column) => $value]),
            ...$this->resource instanceof SalesRights ? ['isRestOfWorld' => $this->resource->row_setting] : [],
        ];
    }
}
