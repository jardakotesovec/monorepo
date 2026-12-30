<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The id of an organisation in the Research Organization Registry, e.g. https://ror.org/05ek4tb53. */
final class RorId implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('#^https://ror\.org/0[a-hj-km-np-tv-z0-9]{6}\d{2}$#D', $value)) {
            $fail('validator.regex')->translate();
        }
    }
}
