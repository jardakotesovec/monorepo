<?php

namespace App\Rules;

use App\Onix\CodeList;
use App\Onix\CodeLists;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/** A date as the format beside it wants it, a code of list 55 of ONIX. "20260210" for YYYYMMDD, "20261" for YYYYQ. */
final class OnixDate implements DataAwareRule, ValidationRule
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @param string $formatName the property with the format */
    public function __construct(private readonly string $formatName) {}

    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $code = $this->data[$this->formatName] ?? null;
        $format = is_string($code) ? app(CodeLists::class)->name(CodeList::DateFormats, $code, 'en') : null;

        // Without a format that is known there is another message beside this one.
        if ($format !== null && ! (is_string($value) && $this->fits($value, $format))) {
            $fail('grid.catalogEntry.dateRequired')->translate();
        }
    }

    /** The names of the formats are patterns: YYYYMMDDThhmm, or "YYYY (H)" for a year of the Islamic calendar. */
    private function fits(string $date, string $format): bool
    {
        return str_starts_with($format, 'Text string')
            || preg_match('/^'.preg_replace('/[^T]/', '\d', Str::before($format, ' ')).'$/D', $date) === 1;
    }
}
