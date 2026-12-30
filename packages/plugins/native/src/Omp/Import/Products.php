<?php

namespace NativeXml\Omp\Import;

use App\Models\PublicationFormat;
use App\Onix\CodeList;
use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Submission;

/**
 * Takes out of the file what ONIX says about a publication format, as App\Onix\ProductWriter writes it. What ONIX has from
 * elsewhere, such as the title and the contributors, is in the elements of the native format already.
 */
final readonly class Products
{
    private const string DOI = '06';

    /** Our own number of a format that has no other. */
    private const string OWN_NUMBER = 'PKID';

    /** What is measured, by its number in list 48, and the column of a format. */
    private const array MEASURES = ['01' => 'height', '02' => 'width', '03' => 'thickness', '08' => 'weight'];

    /** Of list 23: the pages before and after the text, and the size of the file. */
    private const array EXTENTS = ['03' => 'front_matter', '04' => 'back_matter', '22' => 'file_size'];

    /** Pages can be counted as "xii". */
    private const string ROMAN = 'regex:/^([MDCLXVI]+|[mdclxvi]+)$/D';

    /** Of list 31 */
    private const array PRECISIONS = ['01' => 'exact', '03' => 'from', '04' => 'to'];

    /** The number of list 28. Version 3 has the code of the audience in its place, and always this as the code. */
    private const string LIST_OF_AUDIENCES = '01';

    public function __construct(private Markets $markets) {}

    /**
     * @param  Element  $element  the format, with a `Product` or without
     * @param  PublicationFormat  $format  saved, with its files
     */
    public function take(Element $element, PublicationFormat $format, Session $session): void
    {
        if (($product = $element->child('Product')) === null) {
            return;
        }

        $onix = new OnixReader($session);
        $description = $product->child('DescriptiveDetail');
        $publishing = $product->child('PublishingDetail');
        $supply = $product->child('ProductSupply')?->child('SupplyDetail');

        $format->update([
            'product_composition_code' => $onix->code($description, 'ProductComposition', CodeList::ProductCompositions),
            'product_form_detail_code' => $onix->code($description, 'ProductFormDetail', CodeList::ProductFormDetails),
            'technical_protection_code' => $onix->code($description, 'EpubTechnicalProtection', CodeList::TechnicalProtections),
            'country_manufacture_code' => $onix->code($description, 'CountryOfManufacture', CodeList::Countries),
            'imprint' => $onix->text($publishing?->child('Imprint'), 'ImprintName'),
            'product_availability_code' => $onix->code($supply, 'ProductAvailability', CodeList::ProductAvailabilities),
            'returnable_indicator_code' => $onix->code($supply?->child('ReturnsConditions'), 'ReturnsCode', CodeList::ReturnIndicators),
            ...$description === null ? [] : [...$this->measures($description, $onix), ...$this->extents($description, $format, $onix)],
        ]);

        // Also one that belongs to something else already and was left out.
        $hasDoi = array_any($element->all('id'), fn (Element $id) => $id->attribute('type') === 'doi');

        $this->takeIdentifiers($product, $hasDoi, $format, $onix);
        $this->takeDates($product, $format, $onix);
        $this->markets->take($product, $format, $onix);

        if ($description !== null) {
            $this->takeAudience($description, $format->publication->submission, $onix, $session);
        }
    }

    /** @return array<string, string|null> */
    private function measures(Element $description, OnixReader $onix): array
    {
        $measures = [];

        foreach ($description->all('Measure') as $measure) {
            if ($column = self::MEASURES[$measure->text('MeasureType')] ?? null) {
                $measures[$column] = $onix->number($measure, 'Measurement');
                $measures["{$column}_unit_code"] = $onix->code($measure, 'MeasureUnitCode', CodeList::MeasureUnits);
            }
        }

        return $measures;
    }

    /** @return array<string, string|null> */
    private function extents(Element $description, PublicationFormat $format, OnixReader $onix): array
    {
        $extents = [];

        foreach ($description->all('Extent') as $extent) {
            if ($column = self::EXTENTS[$extent->text('ExtentType')] ?? null) {
                $extents[$column] = $onix->text($extent, 'ExtentValueRoman', [self::ROMAN, 'max:255']) ?? $onix->number($extent, 'ExtentValue');
            }
        }

        // If nobody has said a size, ONIX has that of the files. Taken for one that was said, it would stay when the files change.
        // Version 3 counts whole megabytes, and has always ".3" after them.
        $counted = $format->load('files.file')->sizeOfFiles();

        if (in_array($extents['file_size'] ?? null, [(string) $counted, floor($counted).'.3'], true)) {
            unset($extents['file_size']);
        }

        return $extents;
    }

    private function takeIdentifiers(Element $product, bool $hasDoi, PublicationFormat $format, OnixReader $onix): void
    {
        foreach ($product->all('ProductIdentifier') as $identifier) {
            $code = $onix->code($identifier, 'ProductIDType', CodeList::IdentificationCodeTypes);
            $value = $onix->text($identifier, 'IDValue');

            $isKnown = $identifier->text('IDTypeName') === self::OWN_NUMBER || ($code === self::DOI && $hasDoi);

            if ($code !== null && $value !== null && ! $isKnown) {
                $format->identificationCodes()->firstOrCreate(['code' => $code, 'value' => $value]);
            }
        }
    }

    private function takeDates(Element $product, PublicationFormat $format, OnixReader $onix): void
    {
        foreach ($product->allIn('PublishingDetail', 'PublishingDate') as $date) {
            $role = $onix->code($date, 'PublishingDateRole', CodeList::DateRoles);
            [$day, $dateFormat] = $onix->date($date);

            if ($role !== null && $day !== null) {
                $format->publicationDates()->firstOrCreate(['role' => $role, 'date' => $day, 'date_format' => $dateFormat]);
            }
        }
    }

    /** It is about the book, so every format says the same. */
    private function takeAudience(Element $description, Submission $book, OnixReader $onix, Session $session): void
    {
        $audience = $description->child('Audience');
        $isOfVersion3 = $audience?->text('AudienceCodeType') !== self::LIST_OF_AUDIENCES;
        $range = $description->child('AudienceRange');
        $ends = [];

        foreach ($range->children ?? [] as $position => $element) {
            $end = $element->name === 'AudienceRangePrecision' ? self::PRECISIONS[$element->value()] ?? null : null;

            // Each precision is followed by its value, which can be a grade, an age or something else.
            if ($end !== null) {
                $ends["audience_range_$end"] = $session->valid(($range->children[$position + 1] ?? null)?->value(), ['max:255']);
            }
        }

        $book->update(array_filter([
            'audience' => $onix->code($audience, $isOfVersion3 ? 'AudienceCodeType' : 'AudienceCodeValue', CodeList::Audiences),
            'audience_range_qualifier' => $onix->code($range, 'AudienceRangeQualifier', CodeList::AudienceRangeQualifiers),
            ...$ends,
        ], filled(...)));
    }
}
