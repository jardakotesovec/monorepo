<?php

namespace Pkp\Core\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Text in which %x stands for the identifier of the publisher and so on. */
final readonly class DoiSuffixPattern implements ValidationRule
{
    /** @param string $symbols the letters that stand for something after a percent sign */
    public function __construct(private string $symbols) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match("/^(%[$this->symbols]|[".DoiName::CHARACTERS.'])+$/D', $value)) {
            $fail('doi.editor.doiSuffixInvalidCharacters')->translate();
        }
    }
}
