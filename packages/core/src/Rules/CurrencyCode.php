<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\Intl\Currencies;

/** ISO 4217, e.g. EUR. */
final class CurrencyCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Currencies::exists($value)) {
            $fail('validator.currency')->translate();
        }
    }
}
