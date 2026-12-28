<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A DOI without https://doi.org/, e.g. 10.1234/abc. */
final class DoiName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^10(\.\d+)+\/./', $value)) {
            $fail('validator.regex')->translate();
        } elseif (! preg_match('/^['.DoiSuffixPattern::CHARACTERS.']+$/D', $value)) {
            $fail('doi.editor.doiSuffixInvalidCharacters')->translate();
        }
    }
}
