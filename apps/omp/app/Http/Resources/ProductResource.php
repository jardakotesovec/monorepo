<?php

namespace App\Http\Resources;

use App\Models\PublicationFormat;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Http\Resources\Resource;

/**
 * A publication format as a product of the book trade.
 *
 * @mixin PublicationFormat
 */
final class ProductResource extends Resource
{
    /** @return list<string> to load before */
    public static function relations(): array
    {
        return ['files.file', ...PublicationFormat::PRODUCT_PARTS];
    }

    public function toArray(Request $request): array
    {
        return [
            ...collect($this->only(PublicationFormat::PRODUCT_COLUMNS))->mapWithKeys(fn (mixed $value, string $column) => [Str::camel($column) => $value]),
            // In megabytes, for a digital one without a `fileSize` of its own.
            'sizeOfFiles' => $this->sizeOfFiles(),
            'identificationCodes' => ProductPartResource::collection($this->identificationCodes),
            'publicationDates' => ProductPartResource::collection($this->publicationDates),
            'salesRights' => ProductPartResource::collection($this->salesRights),
            'markets' => ProductPartResource::collection($this->markets),
        ];
    }
}
