<?php

namespace Urn;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Text with symbols of Pkp\Core\Identifiers\Pattern, and without anything that cannot be in a URN. */
final readonly class SuffixPattern implements ValidationRule
{
    /** @param string $symbols the letters that can come after a "%" */
    public function __construct(private string $symbols) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match("/^(%[$this->symbols]|[^%\s?#])+$/Du", $value)) {
            $fail('plugins.pubIds.urn.manager.settings.urnSuffixPattern.invalid')->translate();
        }
    }
}
