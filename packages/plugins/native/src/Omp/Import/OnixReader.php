<?php

namespace NativeXml\Omp\Import;

use App\Onix\CodeList;
use App\Rules\OnixCode;
use App\Rules\OnixDate;
use App\Rules\OnixNumber;
use Illuminate\Support\Facades\Validator;
use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;

/** Reads texts, codes, numbers and dates of ONIX. What a form would refuse is null, and reported. */
final readonly class OnixReader
{
    /** YYYYMMDD */
    private const string DAY = '00';

    public function __construct(private Session $session) {}

    /**
     * @param  Element|null  $parent  null if the file does not have it
     * @param  list<string>  $rules
     */
    public function text(?Element $parent, string $name, array $rules = ['max:255']): ?string
    {
        return $this->session->valid($parent?->text($name), $rules);
    }

    public function code(?Element $parent, string $name, CodeList $list): ?string
    {
        return $this->session->valid($parent?->text($name), [new OnixCode($list)]);
    }

    public function number(?Element $parent, string $name): ?string
    {
        return $this->session->valid($parent?->text($name), [new OnixNumber]);
    }

    /**
     * A date with its format, which is an attribute or an element beside it.
     *
     * @return array{string|null, string} the date and the code of its format
     */
    public function date(?Element $parent): array
    {
        $date = $parent?->text('Date');
        $format = $this->session->valid($parent?->child('Date')?->attribute('dateformat') ?? $parent?->text('DateFormat'), [new OnixCode(CodeList::DateFormats)]) ?? self::DAY;

        if ($date !== null && Validator::make(['format' => $format, 'date' => $date], ['date' => ['max:255', new OnixDate('format')]])->fails()) {
            $this->session->warning('plugins.importexport.native.import.warning.invalidValue', ['value' => $date]);

            return [null, $format];
        }

        return [$date, $format];
    }

    /** @return array{countries_included: list<string>, countries_excluded: list<string>, regions_included: list<string>, regions_excluded: list<string>} */
    public function territory(?Element $territory): array
    {
        return [
            'countries_included' => $this->codes($territory, 'CountriesIncluded', CodeList::Countries),
            'countries_excluded' => $this->codes($territory, 'CountriesExcluded', CodeList::Countries),
            'regions_included' => $this->codes($territory, 'RegionsIncluded', CodeList::Regions),
            'regions_excluded' => $this->codes($territory, 'RegionsExcluded', CodeList::Regions),
        ];
    }

    /** @return list<string> */
    private function codes(?Element $parent, string $name, CodeList $list): array
    {
        $codes = preg_split('/\s+/', $parent?->text($name) ?? '', flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter($codes, fn (string $code) => $this->session->valid($code, [new OnixCode($list)]) !== null));
    }
}
