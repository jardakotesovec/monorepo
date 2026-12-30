<?php

namespace App\Onix\Parts;

use App\Onix\CodeList;
use App\Onix\Product;
use App\Onix\Thema;
use Illuminate\Support\Facades\Lang;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Support\Term;
use Pkp\Core\Website\License;

/** What it is, as a book and as a thing: form and size, titles, people, language, subjects and readers. */
final readonly class DescriptiveDetail
{
    private const string SINGLE_ITEM = '00';

    private const string UNDEFINED_FORM = '00';

    /** Of list 31 */
    private const string EXACTLY = '01';

    private const string FROM = '03';

    private const string TO = '04';

    private const string PAGES = '03';

    private const string MEGABYTES = '19';

    /** What is measured, by its number in list 48, and the column of a format. */
    private const array MEASURES = ['01' => 'height', '02' => 'width', '03' => 'thickness', '08' => 'weight'];

    /** As the form for them has it. */
    private const array NAMES = [
        'height' => 'monograph.publicationFormat.productHeight',
        'width' => 'monograph.publicationFormat.productWidth',
        'thickness' => 'monograph.publicationFormat.productThickness',
        'weight' => 'monograph.publicationFormat.productWeight',
    ];

    public function __construct(private Contributors $contributors, private Thema $thema) {}

    /** @return array<int|string, mixed> */
    public function of(Product $product): array
    {
        $format = $product->format;
        $isPrinted = $format->physical_format;

        return [
            'ProductComposition' => $product->code('ProductComposition', CodeList::ProductCompositions, $format->product_composition_code) ?? self::SINGLE_ITEM,
            'ProductForm' => $product->code('ProductForm', CodeList::ProductForms, $format->entry_key) ?? self::UNDEFINED_FORM,
            'ProductFormDetail' => $product->code('ProductFormDetail', CodeList::ProductFormDetails, $format->product_form_detail_code),
            'Measure' => $isPrinted ? $this->measures($product) : null,
            'CountryOfManufacture' => $product->code('CountryOfManufacture', CodeList::Countries, $format->country_manufacture_code),
            'EpubTechnicalProtection' => $isPrinted ? null : $product->code('EpubTechnicalProtection', CodeList::TechnicalProtections, $format->technical_protection_code),
            'EpubLicense' => $this->license($product),
            ...$this->series($product),
            'TitleDetail' => ['TitleType' => '01', 'TitleElement' => [
                'TitleElementLevel' => '01',
                ...$this->title($product->publication->prefix->in($product->locale), $product->text($product->publication->title), WorkMetadata::plain($product->publication->subtitle->in($product->locale))),
            ]],
            ...$this->contributors->of($product),
            'Language' => $this->language($product),
            'Extent' => [
                $this->extent('03', $this->pages($product, $format->front_matter)),
                $this->extent('04', $this->pages($product, $format->back_matter)),
                $isPrinted ? [] : $this->extent('22', ['ExtentValue' => $product->number('ExtentValue', $format->file_size ?: $format->sizeOfFiles())], self::MEGABYTES),
            ],
            'Subject' => [$this->keywords($product), ...$this->subjects($product)],
            'Audience' => $this->audience($product),
            'AudienceRange' => $this->audienceRange($product),
        ];
    }

    /** @return list<array<string, string>> */
    private function measures(Product $product): array
    {
        $measures = [];

        foreach (self::MEASURES as $type => $column) {
            $size = $product->number('Measurement', $product->format->getAttribute($column));
            $unit = $product->code('MeasureUnitCode', CodeList::MeasureUnits, $product->format->getAttribute("{$column}_unit_code"));

            if ($size !== null && $unit !== null) {
                $measures[] = ['MeasureType' => $type, 'Measurement' => $size, 'MeasureUnitCode' => $unit];
            } elseif ($size !== null) {
                $product->leaveOut('onix.leftOut.unit', ['value' => $size, 'measure' => __(self::NAMES[$column])]);
            }
        }

        return $measures;
    }

    /** Only those of Creative Commons, whose names everybody understands. */
    private function license(Product $product): array
    {
        $url = $product->publication->license_url ?? '';
        $license = new License($url);

        if ($license->mark() === null) {
            return [];
        }

        $key = "submission.license.cc.{$license->badge()}4";

        return [
            'EpubLicenseName' => str_ends_with($license->mark(), ' 4.0') && Lang::has($key, $product->locale) ? __($key, [], $product->locale) : $license->mark(),
            'EpubLicenseExpression' => ['EpubLicenseExpressionType' => '02', 'EpubLicenseExpressionLink' => $url],
        ];
    }

    private function series(Product $product): array
    {
        $series = $product->publication->section;

        if ($series === null) {
            return ['NoCollection' => true];
        }

        $locale = filled($series->title->in($product->locale)) ? $product->locale : $product->press->primary_locale;

        return ['Collection' => ['CollectionType' => '10', 'TitleDetail' => ['TitleType' => '01', 'TitleElement' => [
            'TitleElementLevel' => '02',
            'PartNumber' => $product->publication->series_position,
            ...$this->title($series->getAttribute('prefix')->in($locale), (string) $series->title->best($locale), $series->getAttribute('subtitle')->in($locale)),
        ]]]];
    }

    private function title(?string $prefix, string $title, ?string $subtitle): array
    {
        return [...filled($prefix) ? ['TitlePrefix' => $prefix] : ['NoPrefix' => true], 'TitleWithoutPrefix' => $title, 'Subtitle' => $subtitle];
    }

    private function language(Product $product): array
    {
        $code = $product->code('LanguageCode', CodeList::Languages, Languages::toBibliographic($product->locale));

        return $code === null ? [] : ['LanguageRole' => '01', 'LanguageCode' => $code];
    }

    /** @return array<string, string|null> pages before and after the text are often counted as "xii" */
    private function pages(Product $product, ?string $count): array
    {
        return preg_match('/^([MDCLXVI]+|[mdclxvi]+)$/D', $count ?? '') === 1
            ? ['ExtentValueRoman' => $count]
            : ['ExtentValue' => $product->number('ExtentValue', $count)];
    }

    /** @param array<string, string|null> $value */
    private function extent(string $type, array $value, string $unit = self::PAGES): array
    {
        return array_filter($value) === [] ? [] : ['ExtentType' => $type, ...$value, 'ExtentUnit' => $unit];
    }

    private function keywords(Product $product): array
    {
        $keywords = array_column($product->publication->keywords->in($product->locale) ?? [], 'name');

        return $keywords === [] ? [] : ['SubjectSchemeIdentifier' => '20', 'SubjectHeadingText' => implode('; ', $keywords)];
    }

    /** Those that were picked from Thema, also if the press does not ask for them any more. The first one is the main subject. */
    private function subjects(Product $product): array
    {
        return collect($product->publication->subjects->in($product->locale))
            ->filter(fn (Term $subject) => $subject->source === Thema::SOURCE && filled($subject->identifier))->values()
            ->map(fn (Term $subject, int $position) => [
                'MainSubject' => $position === 0,
                'SubjectSchemeIdentifier' => '93',
                'SubjectSchemeVersion' => $this->thema->version($product->locale),
                'SubjectCode' => $subject->identifier,
                'SubjectHeadingText' => $this->thema->name($subject->identifier, $product->locale) ?? $subject->name,
            ])->all();
    }

    private function audience(Product $product): array
    {
        $code = $product->code('AudienceCodeValue', CodeList::Audiences, $product->book->audience);

        // The number of list 28, from which the code is.
        return $code === null ? [] : ['AudienceCodeType' => '01', 'AudienceCodeValue' => $code];
    }

    /** What the values are depends on the qualifier, e.g. grades or years, so they are what was typed in. */
    private function audienceRange(Product $product): array
    {
        $qualifier = $product->code('AudienceRangeQualifier', CodeList::AudienceRangeQualifiers, $product->book->audience_range_qualifier);
        $value = fn (string $precision, string $end): array => filled($value = $product->book->getAttribute("audience_range_$end"))
            ? [['AudienceRangePrecision' => $precision, 'AudienceRangeValue' => $value]]
            : [];
        $values = $value(self::EXACTLY, 'exact') ?: [...$value(self::FROM, 'from'), ...$value(self::TO, 'to')];

        return $qualifier === null || $values === [] ? [] : ['AudienceRangeQualifier' => $qualifier, ...$values];
    }
}
