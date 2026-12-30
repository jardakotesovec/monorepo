<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A price, a measure or a size as ONIX has it: digits, and up to three behind a point. "1e3" is a number for PHP only. */
final readonly class OnixNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_scalar($value) || preg_match('/^(\d{1,9}|\d{0,9}\.\d{1,3})$/D', (string) $value) !== 1) {
            $fail('validation.numeric')->translate();
        }
    }
}
