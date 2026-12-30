<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** A DOI without https://doi.org/, e.g. 10.1234/abc. */
final class DoiName implements ValidationRule
{
    /** Those that DOIs should consist of, for a regular expression. */
    public const string CHARACTERS = '-._;()\/A-Za-z0-9';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^10(\.\d+)+\/./', $value)) {
            $fail('validator.regex')->translate();
        } elseif (! preg_match('/^['.self::CHARACTERS.']+$/D', $value)) {
            $fail('doi.editor.doiSuffixInvalidCharacters')->translate();
        }
    }
}
