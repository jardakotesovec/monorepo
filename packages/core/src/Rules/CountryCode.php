<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\Intl\Countries;

/** ISO 3166-1 alpha-2, e.g. CZ. */
final class CountryCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Countries::exists($value)) {
            $fail('validator.country')->translate();
        }
    }
}
