<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Text in which %v stands for the volume and so on, see App\Dois\SuffixGenerator. */
final class DoiSuffixPattern implements ValidationRule
{
    /** What a suffix can consist of, for a character class of a regular expression. */
    public const string CHARACTERS = '-._;()\/A-Za-z0-9';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(%[jxviYapg]|['.self::CHARACTERS.'])+$/D', $value)) {
            $fail('doi.editor.doiSuffixInvalidCharacters')->translate();
        }
    }
}
