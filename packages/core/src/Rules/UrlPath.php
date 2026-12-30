<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** What takes the place of the id in an address, e.g. "special-issue-2026". Only digits would be taken for an id. */
final class UrlPath implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[a-zA-Z0-9]+(?:[._-][a-zA-Z0-9]+)*$/D', $value)) {
            $fail('validator.alpha_dash_period')->translate();
        } elseif (ctype_digit($value)) {
            $fail('publication.urlPath.numberInvalid')->translate();
        } elseif (strlen($value) > 64) {
            $fail('validation.max.string')->translate(['max' => 64]);
        }
    }
}
