<?php

namespace App\Onix;

use App\Models\PublicationFormat;
use App\Onix\Parts\CollateralDetail;
use App\Onix\Parts\DescriptiveDetail;
use App\Onix\Parts\ProductSupply;
use App\Onix\Parts\PublishingDetail;
use App\Onix\Parts\RelatedMaterial;
use Pkp\Core\Xml\XmlBuilder;

/**
 * Writes a publication format as what ONIX 3.0 calls a product: everything that the book trade wants to know, see
 * https://www.editeur.org/93/Release-3.0-Downloads. The blocks of a product have a class each.
 */
final readonly class ProductWriter
{
    /** Of all elements. The root of the file has to name it. */
    public const string NAMESPACE = 'http://ns.editeur.org/onix/3.0/reference';

    /** The message for a tax whose amount is not known. */
    public const string TAX_LEFT_OUT = 'onix.leftOut.tax';

    /** What is read of a version. Load these before asking for more than one. */
    public const array VERSION = [
        'section', 'termRows', 'contributors' => ['roles', 'affiliations.organization'],
        'publicationFormats' => ['doi', 'files.file', ...PublicationFormat::PRODUCT_PARTS],
    ];

    /** The same for a book and its current version. */
    public const array RELATIONS = ['context', 'funders.organization', 'representatives', 'currentPublication' => self::VERSION];

    private const string CONFIRMED_ON_PUBLICATION = '03';

    /** In list 3 of ONIX: a bibliographic agency. */
    private const string SOURCE = '04';

    public function __construct(
        private CodeLists $codes,
        private DescriptiveDetail $description,
        private CollateralDetail $collateral,
        private PublishingDetail $publishing,
        private RelatedMaterial $related,
        private ProductSupply $supply,
    ) {}

    /**
     * @param  string|null  $prefix  of the names inside, for a file of another format whose root does not name this one
     * @return array<string, string> what ONIX does not allow and is therefore not in the file, for the person who asked for it: the name of
     *                               the message by its text
     */
    public function write(XmlBuilder $xml, PublicationFormat $format, ?string $prefix = null): array
    {
        $product = new Product($format, $this->codes);
        $xml->open('Product', $prefix === null ? [] : ["xmlns:$prefix" => self::NAMESPACE]);

        Elements::write($xml, [
            'RecordReference' => implode('.', [parse_url(config('app.url'), PHP_URL_HOST), $product->press->path, $format->id]),
            'NotificationType' => self::CONFIRMED_ON_PUBLICATION,
            'RecordSourceType' => self::SOURCE,
            'ProductIdentifier' => $product->identifiersOf($format) ?: ['ProductIDType' => '01', 'IDTypeName' => 'PKID', 'IDValue' => $format->id],
            'DescriptiveDetail' => $this->description->of($product),
            'CollateralDetail' => $this->collateral->of($product),
            'PublishingDetail' => $this->publishing->of($product),
            'RelatedMaterial' => $this->related->of($product),
            'ProductSupply' => $this->supply->of($product),
        ], $prefix === null ? '' : "$prefix:");

        $xml->close();

        return $product->leftOut();
    }
}
