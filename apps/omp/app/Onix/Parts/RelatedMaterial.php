<?php

namespace App\Onix\Parts;

use App\Models\PublicationFormat;
use App\Onix\Product;

/** The other formats of the same book, each as a product of its own. */
final readonly class RelatedMaterial
{
    private const string ALTERNATIVE_FORMAT = '06';

    /** @return array<string, mixed> */
    public function of(Product $product): array
    {
        return ['RelatedProduct' => $product->publication->publicationFormats
            ->reject(fn (PublicationFormat $other) => $other->is($product->format))
            ->map(fn (PublicationFormat $other) => $product->identifiersOf($other))->filter()->values()
            ->map(fn (array $identifiers) => ['ProductRelationCode' => self::ALTERNATIVE_FORMAT, 'ProductIdentifier' => $identifiers])->all()];
    }
}
