<?php

namespace App\Website;

use App\Models\IdentificationCode;
use App\Models\PublicationDate;
use App\Models\PublicationFormat;
use App\Onix\CodeList;
use App\Onix\CodeLists;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Pkp\Core\Identifiers\AssignedIdentifier;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context as Press;

/**
 * What readers learn about the formats of a book beside their files: the codes and dates of the book trade, identifiers and the size.
 *
 * @phpstan-type Fact array{label: string, value: string}
 * @phpstan-type Details array{format: PublicationFormat, codes: list<Fact>, dates: list<array{label: string, value: string, isHijri: bool}>, identifiers: list<AssignedIdentifier>, dimensions: string}
 */
final readonly class FormatDetails
{
    public function __construct(private CodeLists $lists, private PublicIdentifiers $identifiers) {}

    /**
     * @param  Collection<int, PublicationFormat>  $formats
     * @return list<Details> without those that have nothing to show
     */
    public function of(Collection $formats, Press $press): array
    {
        return $formats
            ->map(fn (PublicationFormat $format) => [
                'format' => $format,
                'codes' => $format->identificationCodes->toBase()->map(fn (IdentificationCode $code) => [
                    'label' => $this->label(CodeList::IdentificationCodeTypes, $code->code),
                    'value' => $code->value,
                ])->values()->all(),
                'dates' => $format->publicationDates->toBase()->map(fn (PublicationDate $date) => [
                    'label' => $this->label(CodeList::DateRoles, $date->role),
                    'value' => $this->readable($date, $press),
                    'isHijri' => str_ends_with($this->formOf($date), '(H)'),
                ])->values()->all(),
                'identifiers' => $this->identifiers->of($format, $press),
                'dimensions' => $format->physical_format ? $this->dimensions($format) : '',
            ])
            ->filter(fn (array $details) => $details['format']->doi !== null || array_any($details, fn (mixed $value, string $name) => $name !== 'format' && filled($value)))
            ->values()->all();
    }

    /** With the code behind the name, by which the book trade knows it: "ISBN-13 (15)". Older lists had other codes. */
    private function label(CodeList $list, string $code): string
    {
        $name = $this->lists->name($list, $code);

        return $name === null ? $code : "$name ($code)";
    }

    /** The form of a date is a pattern such as YYYYMMDD, twice if it is a span. */
    private function formOf(PublicationDate $date): string
    {
        return (string) $this->lists->name(CodeList::DateFormats, $date->date_format, 'en');
    }

    private function readable(PublicationDate $date, Press $press): string
    {
        $form = $this->formOf($date);
        $pattern = Str::before($form, ' ');
        // The time of a day is left out.
        $digits = Str::before($date->date, 'T');

        // A text. Nobody has checked either whether what version 3 stored has the form that it should have.
        if (! ctype_digit($digits) || strlen($date->date) !== strlen($pattern)) {
            return $date->date;
        }

        $isSpan = substr_count($pattern, 'Y') === 8;
        $isDay = str_contains($pattern, 'MMDD') && ! str_ends_with($form, '(H)');

        return collect(str_split($digits, $isSpan ? intdiv(strlen($digits), 2) : strlen($digits)))
            ->map(fn (string $digits) => $isDay ? $this->day($digits, $press) : $this->inParts($digits))
            ->implode('—');
    }

    /** As the press writes it. */
    private function day(string $digits, Press $press): string
    {
        [$year, $month, $day] = array_map(intval(...), [substr($digits, 0, 4), substr($digits, 4, 2), substr($digits, 6)]);

        return checkdate($month, $day, $year) ? Dates::short(CarbonImmutable::create($year, $month, $day), $press) : $digits;
    }

    /** Year, month and day, or the number of a week, a quarter or a season: "2026-03". */
    private function inParts(string $digits): string
    {
        return implode('-', array_filter([substr($digits, 0, 4), ...str_split(substr($digits, 4), 2)], filled(...)));
    }

    private function dimensions(PublicationFormat $format): string
    {
        return collect(['width', 'height', 'thickness'])
            ->filter(fn (string $side) => filled($format->getAttribute($side)))
            ->map(fn (string $side) => $format->getAttribute($side).$format->getAttribute("{$side}_unit_code"))
            ->implode(__('monograph.publicationFormat.productDimensionsSeparator'));
    }
}
