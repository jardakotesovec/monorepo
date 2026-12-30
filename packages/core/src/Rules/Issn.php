<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class Issn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{3}[\dX]$/', $value) || ! $this->hasValidCheckDigit($value)) {
            $fail('validator.issn')->translate();
        }
    }

    /** See http://www.loc.gov/issn/basics/basics-checkdigit.html */
    private function hasValidCheckDigit(string $issn): bool
    {
        $digits = str_replace('-', '', $issn);
        $sum = 0;

        for ($i = 0; $i < 7; $i++) {
            $sum += (int) $digits[$i] * (8 - $i);
        }

        $check = (11 - $sum % 11) % 11;

        return $digits[7] === ($check === 10 ? 'X' : (string) $check);
    }
}
